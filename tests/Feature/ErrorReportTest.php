<?php

use App\Models\ErrorReport;
use App\Models\Link;
use App\Models\User;
use App\Support\PrivateData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

class BreaksOften implements ShouldQueue
{
    use Dispatchable, Illuminate\Bus\Queueable, InteractsWithQueue;

    public int $tries = 2;

    public function handle(): void
    {
        throw new RuntimeException('Mail server is away');
    }
}

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    config(['logging.default' => 'null']);
    $this->admin = User::factory()->create(['is_active' => true])->assignRole('super_admin');
});

test('an error on a page is kept with its cause and without private data', function () {
    Route::get('/broken/{token}', function () {
        User::create(['name' => 'Twice', 'email' => 'ann@example.com', 'password' => 'hunter2hunter2']);
        User::create(['name' => 'Twice', 'email' => 'ann@example.com', 'password' => 'hunter2hunter2']);
    });

    $this->get('/broken/my-token?password=hunter2')->assertStatus(500);
    $this->get('/broken/my-token?password=hunter2')->assertStatus(500);

    $report = ErrorReport::sole();
    expect($report)->times->toBe(2)->failed_jobs->toBe(0)->happened_in->toBe('GET /broken/{token}')
        ->and($report->message)->toContain('UNIQUE constraint failed: users.email')->toContain('insert into')
        ->and($report->toJson())->not->toContain('hunter2')->not->toContain('ann@')->not->toContain('my-token')->not->toContain('$2y$')->not->toContain(json_encode(base_path()));

    $this->get('/no-such-page/at-all')->assertNotFound();
    $this->post('/login', ['email' => 'x'])->assertSessionHasErrors();
    expect(ErrorReport::count())->toBe(1);
});

test('the steps lead to the line in our code', function () {
    $link = new Link(['destination_url' => 'https://shop.example']);
    Schema::drop('settings');
    cache()->flush();
    try {
        $link->isBlocked();
    } catch (Throwable $e) {
        report($e);
    }

    expect(ErrorReport::sole())->location->toStartWith('app/')->trace->toContain('app/Models/Link.php:')->message->toContain('no such table: settings');
});

test('a failed background job counts once per try', function () {
    config(['queue.default' => 'database']);
    BreaksOften::dispatch();
    Artisan::call('queue:work', ['--once' => true]);
    expect(ErrorReport::sole())->times->toBe(1)->failed_jobs->toBe(0)->happened_in->toBe('Background job BreaksOften');

    Artisan::call('queue:work', ['--once' => true]);
    expect(ErrorReport::sole())->times->toBe(2)->failed_jobs->toBe(1)
        ->and(DB::table('failed_jobs')->count())->toBe(1);
});

test('messages that the app logs as errors are kept, with only the safe details', function () {
    Log::warning('Not an error');
    Log::error('Certificate failed', ['output' => ['no such domain'], 'code' => 3, 'customer' => 'Ann']);

    expect(ErrorReport::sole())->message->toBe("Certificate failed\noutput: [\"no such domain\"]\ncode: 3");
});

test('errors outside our own code are told apart by their message', function () {
    foreach (['Disk full at 10', 'Disk full at 11', 'Other'] as $message) {
        Illuminate\Support\Facades\Event::dispatch(new Illuminate\Log\Events\MessageLogged('error', $message));
    }

    expect(ErrorReport::pluck('times', 'message')->all())->toBe(['Disk full at 11' => 2, 'Other' => 1]);
});

test('a broken database does not make an error worse', function () {
    Schema::drop('error_reports');
    Log::error('Something');
    expect(true)->toBeTrue();
});

test('private data is taken out and the rest stays', function (string $text, string $expected) {
    config(['database.connections.mysql.password' => 'Plain-Words-Pass']);
    expect(PrivateData::remove($text))->toBe($expected);
})->with([
    ["Duplicate entry 'Ann O\\'Neil' for key 'users_name'", "Duplicate entry '[hidden]' for key 'users_name'"],
    ["Access denied for user 'app'@'localhost' with Plain-Words-Pass", "Access denied for user 'app'@'localhost' with [hidden]"],
    ['GET https://ann:pw@api.example/v1/x?key=abc failed from 10.1.2.3', 'GET https://api.example/v1/x?[hidden] failed from [ip]'],
    ['Mail to ann.b+c@mail.example.com refused', 'Mail to [email] refused'],
    ['{"password":"abc def","name":"x"} Authorization: Bearer abc.def', '{"password":[hidden],"name":"x"} Authorization: [hidden] [hidden]'],
    ['Key rzp_live_a1B2c3D4e5F6g7 and 5f4dcc3b5aa765d61d8327deb882cf99', 'Key [hidden] and [hidden]'],
    ['Undefined array key "plan" in app/Models/Link.php:12 at 10:31:22', 'Undefined array key "plan" in app/Models/Link.php:12 at 10:31:22'],
    ['Class "App\Notifications\Subscriptions\Confirmed2" not found', 'Class "App\Notifications\Subscriptions\Confirmed2" not found'],
    ['Call to undefined method App\Models\Link::isBad()', 'Call to undefined method App\Models\Link::isBad()'],
]);

test('super admins and Claude see errors and mark them as solved', function () {
    $this->get('/super-admin/errors')->assertRedirect('/login');
    $this->actingAs($this->admin)->get('/super-admin/errors')->assertOk()->assertSee('No errors to solve.');

    $fail = fn () => Log::error('Boom <b>');
    $fail();
    $report = ErrorReport::sole();
    $this->get('/super-admin/errors')->assertSee('Boom &lt;b&gt;', false)->assertSee('Errors (1)');
    $this->get("/super-admin/errors/{$report->ulid}")->assertOk()->assertSee('Mark as solved');
    $this->patch("/super-admin/errors/{$report->ulid}", ['solved' => '1'])->assertRedirect('/super-admin/errors');
    $this->get('/super-admin/errors')->assertDontSee('Boom');
    $this->get('/super-admin/errors?status=solved&search=Boom')->assertSee('Boom');
    $this->get('/super-admin/activity?area=error')->assertSee('Marked as solved');

    $fail();
    expect($report->fresh())->solved_at->toBeNull()->times->toBe(2);

    Passport::actingAs($this->admin->fresh(), ['mcp:use']);
    $call = fn (string $name, array $input) => json_decode($this->postJson('/mcp', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $name, 'arguments' => (object) $input],
    ])->assertOk()->json('result.content.0.text'), true);
    expect($call('list_errors', ['status' => 'open'])['items'][0]['id'])->toBe($report->ulid)
        ->and($call('get_error', ['id' => $report->ulid]))->toHaveKeys(['steps', 'panel_url'])
        ->and($call('set_error_solved', ['id' => $report->ulid, 'solved' => true])['solved_at'])->not->toBeNull();
});

test('old errors are deleted', function () {
    foreach ([91, 89] as $i => $days) {
        ErrorReport::create(['fingerprint' => "f{$i}", 'type' => 'X', 'message' => "m{$days}", 'happened_in' => 'x', 'trace' => '', 'first_seen_at' => now(), 'last_seen_at' => now()->subDays($days)]);
    }
    ErrorReport::deleteOld();
    expect(ErrorReport::pluck('message')->all())->toBe(['m89']);
});
