<?php

use App\Models\ActivityLog;
use App\Models\Link;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\SupportTicket;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\Passport;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $this->customer = User::factory()->create(['email' => 'cara@example.com', 'password' => 'password1', 'is_active' => true])->assignRole('individual');
    $this->admin    = User::factory()->create(['email' => 'root@example.com', 'is_active' => true])->assignRole('super_admin');
    ActivityLog::query()->delete();

    /** Every entry as "who: what", oldest first. */
    $this->entries = fn () => ActivityLog::with('causer')->oldest('id')->get()->map(fn ($entry) => "{$entry->actorName()}: {$entry->description}")->all();
    $this->last    = fn () => ActivityLog::latest('id')->first();
});

test('sign-up, sign-in and deleting an account are logged with the person', function () {
    $this->post('/register', [
        'name' => 'Nia', 'email' => 'nia@example.com', 'password' => 'password1', 'password_confirmation' => 'password1',
        'account_type' => 'individual', 'terms' => '1',
    ])->assertSessionHasNoErrors();
    $this->post('/logout');
    $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'my-secret-typo']);
    $this->post('/login', ['email' => 'cara@example.com', 'password' => 'my-secret-typo']);
    $this->post('/login', ['email' => 'cara@example.com', 'password' => 'password1']);
    $this->put('/app/profile/password', ['current_password' => 'password1', 'password' => 'password2', 'password_confirmation' => 'password2'])->assertSessionHasNoErrors();
    expect(($this->last)()->changeLines())->toBe(['password changed']);
    $this->delete('/app/profile', ['password' => 'password2'])->assertSessionHasNoErrors();

    expect(($this->entries)())->toBe([
        'nia@example.com: Created account nia@example.com',
        'Unknown person: Wrong password for account cara@example.com',
        'cara@example.com: Signed in',
        'cara@example.com: Changed account cara@example.com',
        'cara@example.com: Deleted account cara@example.com',
    ]);
    expect(ActivityLog::all()->toJson())->not->toContain('secret-typo')->not->toContain('password2')->not->toContain('$2y$');
});

test('a customer\'s link changes are logged without secrets', function () {
    $this->actingAs($this->customer);
    $this->post('/app/links', ['destination_url' => 'https://user:hunter2@shop.example/a?token=abc123#x', 'short_code' => 'spring'])->assertSessionHasNoErrors();
    $link = Link::firstWhere('short_code', 'spring');
    expect(($this->entries)())->toBe(['cara@example.com: Created link /spring'])
        ->and(($this->last)()->changeLines())->toBe(['destination: https://shop.example/a?…']);

    $link->update(['password' => 'hunter2', 'title' => 'Sale', 'is_active' => false]);
    expect(($this->last)()->changeLines())->toEqualCanonicalizing(['password changed', 'title changed', 'active: yes → no']);

    $link->increment('clicks_count');
    expect(ActivityLog::count())->toBe(2);

    $this->delete("/app/links/{$link->ulid}");
    expect(($this->last)()->description)->toBe('Deleted link /spring')
        ->and(ActivityLog::all()->toJson())->not->toContain('hunter2')->not->toContain('abc123');
});

test('team and ticket actions are logged', function () {
    $this->actingAs($this->customer);
    $this->post('/app/teams', ['name' => 'Shop'])->assertSessionHasNoErrors();
    $team   = Team::firstWhere('name', 'Shop');
    $member = $team->members()->create(['user_id' => $this->admin->id, 'role' => 'member']);
    $this->delete("/app/teams/{$team->ulid}/members/{$member->id}");

    $this->post('/app/support', ['topic' => 'question', 'subject' => 'Hello', 'message' => 'Private words'])->assertSessionHasNoErrors();
    $ticket = SupportTicket::first();
    $this->post("/app/support/{$ticket->ulid}/reply", ['message' => 'More words']);
    $this->actingAs($this->admin)->post("/super-admin/tickets/{$ticket->ulid}/reply", ['message' => 'Done', 'close' => '1']);

    expect(($this->entries)())->toBe([
        'cara@example.com: Created team Shop',
        'cara@example.com: Joined team Shop as member',
        'cara@example.com: Removed root@example.com from team Shop',
        'cara@example.com: Created ticket "Hello"',
        'cara@example.com: Replied to ticket "Hello"',
        'root@example.com: Replied to ticket "Hello"',
        'root@example.com: Closed ticket "Hello"',
    ]);
    expect(ActivityLog::all()->toJson())->not->toContain('words');
});

test('super admin changes are logged, and what they do as a customer is marked', function () {
    $this->actingAs($this->admin);
    $this->put("/super-admin/users/{$this->customer->ulid}", ['name' => $this->customer->name, 'email' => 'new@example.com', 'is_active' => '1', 'role' => 'team_owner'])->assertSessionHasNoErrors();
    expect(ActivityLog::oldest('id')->get()->flatMap->changeLines()->all())->toBe(['email: cara@example.com → new@example.com', 'role: individual → team_owner']);

    Setting::store('payment', 'razorpay_key_secret', 'hush');
    Setting::store('payment', 'razorpay_key_secret', 'hush2');
    Setting::store('general', 'site_name', 'Shorty');
    expect(($this->last)()->changeLines())->toBe(['value: Shorty'])
        ->and(ActivityLog::all()->toJson())->not->toContain('hush');

    $plan     = Plan::firstWhere('slug', 'pro');
    $features = $plan->features->pluck('feature_value', 'feature_key')->all();
    $this->put("/super-admin/plans/{$plan->ulid}", $plan->only('name', 'price_monthly', 'price_yearly', 'currency') + ['is_active' => '1', 'is_public' => '1', 'features' => ['links_per_month' => '900'] + $features])->assertSessionHasNoErrors();
    expect(($this->last)()->changeLines())->toBe(['links per month: 500 → 900']);

    $this->customer->fresh()->markEmailAsVerified();
    $this->post("/super-admin/impersonate/{$this->customer->ulid}")->assertRedirect('/app');
    expect(($this->last)()->description)->toBe('Signed in as customer new@example.com');
    $this->post('/app/links', ['destination_url' => 'https://shop.example', 'short_code' => 'mine'])->assertSessionHasNoErrors();
    expect(($this->last)())->actorName()->toBe('root@example.com')->properties->toMatchArray(['signed_in_as' => 'new@example.com']);
});

test('the activity page and Claude filter the log', function () {
    $this->actingAs($this->customer);
    Link::create(['user_id' => $this->customer->id, 'short_code' => 'spring', 'destination_url' => 'https://shop.example/<b>']);
    $this->actingAs($this->admin);
    Team::create(['name' => 'Shop', 'slug' => 'shop', 'owner_id' => $this->customer->id]);
    auth()->logout();
    Link::first()->update(['is_active' => false]);

    $this->get('/super-admin/activity')->assertRedirect('/login');
    $this->actingAs($this->customer)->get('/super-admin/activity')->assertForbidden();

    $this->admin->update(['timezone' => 'Nowhere']);
    ActivityLog::latest('id')->first()->delete();
    $this->actingAs($this->admin)->get('/super-admin/activity')->assertOk()
        ->assertSee('Created link /spring')->assertSee('https://shop.example/&lt;b&gt;', false)->assertSee('Automatic');
    $this->get('/super-admin/activity?by=customer')->assertSee('Created link /spring')->assertDontSee('Created team Shop')->assertDontSee('Automatic');
    $this->get('/super-admin/activity?by=admin')->assertSee('Created team Shop')->assertDontSee('link /spring');
    $this->get('/super-admin/activity?by=app&area=link')->assertSee('Changed link /spring')->assertDontSee('Created');
    $this->get('/super-admin/activity?search=cara@example.com')->assertSee('Created link /spring')->assertDontSee('Created team Shop');

    // Claude's change is one entry, not one per record as well.
    $before = ActivityLog::count();
    Passport::actingAs($this->admin->fresh(), ['mcp:use']);
    $call = fn (string $name, array $input) => json_decode($this->postJson('/mcp', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $name, 'arguments' => (object) $input],
    ])->assertOk()->json('result.content.0.text'), true);
    $call('set_link_blocked', ['id' => Link::first()->ulid, 'blocked' => true]);
    expect(ActivityLog::count())->toBe($before + 1);
    expect($call('list_activity', ['by' => 'claude']))->total->toBe(1)->items->{0}->by->toBe('root@example.com through Claude');
    expect($call('list_activity', ['area' => 'link', 'by' => 'app'])['items'][0]['details'])->toBe(['active: yes → no']);

    $this->actingAs($this->admin, 'web')->get('/super-admin/activity?by=claude&area=claude')->assertSee('through Claude');
});

test('old entries are deleted', function () {
    foreach ([91, 89, 0] as $days) {
        $this->travelTo(now()->subDays($days), fn () => $this->customer->update(['is_active' => $days === 89]));
    }
    $this->customer->update(['name' => 'Cara']);
    $count = ActivityLog::count();
    ActivityLog::deleteOld();

    expect(ActivityLog::count())->toBe($count - 1)
        ->and(ActivityLog::min('created_at'))->toBeGreaterThan(now()->subDays(90)->toDateTimeString());
});
