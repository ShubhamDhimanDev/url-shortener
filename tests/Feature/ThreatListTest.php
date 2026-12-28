<?php

use App\Models\Link;
use App\Models\User;
use App\Services\SpamDetectionService;
use App\Services\ThreatListService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Http;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    // A folder of its own, so the tests never touch a real copy of the list.
    $this->app->useStoragePath(sys_get_temp_dir() . '/threat-list-test-' . getmypid());
    foreach (['app/private', 'framework/views'] as $folder) {
        File::ensureDirectoryExists(storage_path($folder));
    }
    $this->threats = app(ThreatListService::class);

    $names = array_map(fn (int $i) => "site{$i}.example", range(1, 60000));
    $this->body = "# Title: test\n" . implode("\n", ['zz.last.example', 'aa.first.example', 'bad-site.example', ...$names]) . "\n";
    $this->download = function (string $body, int $status = 200) {
        Http::swap(new Illuminate\Http\Client\Factory);
        Http::fake(['raw.githubusercontent.com/*' => Http::response($body, $status)]);
        Illuminate\Support\Sleep::fake();

        return $this->artisan('links:update-threat-list');
    };
});

afterEach(fn () => File::deleteDirectory(storage_path()));

test('the downloaded list finds exactly its websites and their subdomains', function () {
    expect($this->threats->contains('site1.example'))->toBeFalse()->and($this->threats->updatedAt())->toBeNull();

    ($this->download)($this->body)->assertSuccessful();

    foreach (['aa.first.example', 'zz.last.example', 'site1.example', 'site60000.example', 'www.bad-site.example', 'a.b.site777.example'] as $listed) {
        expect($this->threats->contains($listed))->toBeTrue($listed);
    }
    foreach (['example', 'first.example', 'site60001.example', 'notbad-site.example', 'site1.example.org', '', 'zzzz.zz', '# title: test'] as $other) {
        expect($this->threats->contains($other))->toBeFalse($other);
    }
});

test('a failed or incomplete download keeps the old copy', function () {
    ($this->download)($this->body)->assertSuccessful();
    ($this->download)('oops', 500)->assertFailed();
    ($this->download)("only.example\n")->assertFailed();

    expect($this->threats->contains('site5.example'))->toBeTrue();
});

test('links to listed websites are refused and blocked until an admin allows the website', function () {
    $this->seed(DatabaseSeeder::class);
    $user  = User::factory()->create(['is_active' => true])->assignRole('individual');
    $admin = User::factory()->create(['is_active' => true])->assignRole('super_admin');
    Link::create(['user_id' => $user->id, 'short_code' => 'spring', 'destination_url' => 'https://login.bad-site.example/x']);
    ($this->download)($this->body)->assertSuccessful();

    $this->actingAs($user)->post('/app/links', ['destination_url' => 'https://bad-site.example'])->assertSessionHas('error');
    $this->get('/spring')->assertStatus(410);

    $this->actingAs($admin)->get('/super-admin/links')->assertOk()->assertSee('Blocked website')->assertSee('Last updated');
    $this->put('/super-admin/links/websites', ['allowlist' => 'bad-site.example'])->assertSessionHas('success');
    $this->get('/spring')->assertRedirect('https://login.bad-site.example/x');

    $this->put('/super-admin/links/websites', ['allowlist' => '']);
    $this->get('/spring')->assertStatus(410);
});

test('allowing a website wins over the threat list and an earlier block', function () {
    ($this->download)($this->body)->assertSuccessful();
    $spam = app(SpamDetectionService::class);
    $spam->saveWebsites('blocklist', "bad-site.example\nother.example");

    $spam->allowWebsite('https://www.bad-site.example/page?a=1,2');

    expect($spam->isBlocklistedDestination('https://login.bad-site.example'))->toBeFalse()
        ->and($spam->websites('blocklist'))->toBe(['other.example'])
        ->and($spam->websites('allowlist'))->toBe(['bad-site.example']);
});
