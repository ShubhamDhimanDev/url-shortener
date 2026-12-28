<?php

use App\Jobs\RecordLinkClickJob;
use App\Models\Domain;
use App\Models\Link;
use App\Models\User;
use App\Services\SpamDetectionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Queue;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    Queue::fake([RecordLinkClickJob::class]);

    $this->user = User::factory()->create(['is_active' => true]);
    $this->user->assignRole('individual');
    $this->admin = User::factory()->create(['is_active' => true]);
    $this->admin->assignRole('super_admin');

    $this->link = Link::create([
        'user_id' => $this->user->id, 'short_code' => 'spring', 'destination_url' => 'https://shop.bad.example/login',
        'seo_title' => 'Spring sale', 'has_public_page' => true,
    ]);
    $this->domain = fn (User $owner, string $name) => Domain::create([
        'user_id' => $owner->id, 'domain' => $name, 'is_verified' => true, 'is_active' => true,
    ]);
    $this->assertBlocked = function () {
        $this->get('/spring')->assertStatus(410)->assertSee('We blocked this link')->assertDontSee('bad.example');
        $this->get('/spring', ['User-Agent' => 'WhatsApp/2.23.20.0 A'])->assertStatus(410)->assertDontSee('Spring sale');
        $this->get('/spring/info')->assertNotFound();
        $this->post('/spring/unlock', ['password' => 'secret'])->assertStatus(410);
        Queue::assertNothingPushed();
    };
});

test('an admin can block a link everywhere and unblock it', function () {
    $toggle = "/super-admin/links/{$this->link->ulid}/toggle-blocked";
    $this->get('/spring')->assertRedirect(); // now cached
    Queue::fake([RecordLinkClickJob::class]);

    $this->actingAs($this->user)->patch($toggle)->assertForbidden();
    $this->actingAs($this->admin)->patch($toggle)->assertSessionHas('success');

    ($this->assertBlocked)();
    $this->get('/super-admin/links?status=blocked&search=https://localhost/spring')->assertOk()->assertSee('Unblock');
    $this->actingAs($this->user)->get("/app/links/{$this->link->ulid}")->assertOk()->assertSee('This link is blocked');
    $this->get('/app/links')->assertOk()->assertSee('Blocked');

    $this->actingAs($this->admin)->patch($toggle);
    $this->get('/spring')->assertRedirect('https://shop.bad.example/login');
});

test('the blocklist stops existing links and refuses new and edited ones', function () {
    $this->actingAs($this->admin)
        ->put('/super-admin/links/websites', ['blocklist' => "https://www.Bad.example/page\n\n*.worse.example"])
        ->assertSessionHas('success');
    expect(app(SpamDetectionService::class)->websites('blocklist'))->toBe(['bad.example', 'worse.example']);

    ($this->assertBlocked)();

    $this->actingAs($this->user);
    $this->post('/app/links', ['destination_url' => 'https://bad.example./x'])->assertSessionHas('error');
    $this->post('/app/links', ['destination_url' => 'https://notbad.example/x'])->assertSessionHas('success');

    $other = Link::firstWhere('destination_url', 'https://notbad.example/x');
    $this->put("/app/links/{$other->ulid}", ['destination_url' => 'https://a.worse.example'])->assertSessionHas('error');
    expect($other->refresh()->destination_url)->toBe('https://notbad.example/x');
});

test('creating and editing refuse the same unsafe destinations', function (string $url) {
    $this->actingAs($this->user);

    $refused = fn ($response) => expect(session()->has('error') || session()->has('errors'))->toBeTrue();
    $refused($this->post('/app/links', ['destination_url' => $url]));
    session()->flush();
    $this->actingAs($this->user);
    $refused($this->put("/app/links/{$this->link->ulid}", ['destination_url' => $url]));

    expect(Link::count())->toBe(1)
        ->and($this->link->refresh()->destination_url)->toBe('https://shop.bad.example/login');
})->with([
    'http://localhost/x', 'http://127.0.0.1', 'http://10.0.0.5', 'http://169.254.169.254/latest', 'http://[::1]/',
    'http://[::ffff:127.0.0.1]/', 'http://2130706433/', 'http://0x7f.0.0.1/', 'javascript://example.com/%0Aalert(1)', 'ftp://example.com/x',
]);

test('a public IP address is still a valid destination', function () {
    $this->actingAs($this->user)->post('/app/links', ['destination_url' => 'http://8.8.8.8/x'])->assertSessionHas('success');
});

test('a link can only move to a domain of its owner', function () {
    $mine   = ($this->domain)($this->user, 'go.mine.example');
    $theirs = ($this->domain)($this->admin, 'go.theirs.example');
    $save   = fn (Domain $domain) => $this->actingAs($this->user)
        ->put("/app/links/{$this->link->ulid}", ['destination_url' => 'https://example.com', 'domain_id' => $domain->id]);

    $save($theirs)->assertSessionHas('error');
    expect($this->link->refresh()->domain_id)->toBeNull();

    $save($mine)->assertSessionHas('success');
    expect($this->link->refresh()->domain_id)->toBe($mine->id);
});

test('a custom domain opens only its own links', function () {
    $mine = ($this->domain)($this->user, 'go.mine.example');
    ($this->domain)($this->admin, 'go.theirs.example');
    $this->link->update(['domain_id' => $mine->id]);
    Link::create(['user_id' => $this->user->id, 'short_code' => 'plain', 'destination_url' => 'https://example.com']);

    $this->get('http://go.mine.example/spring')->assertRedirect();
    $this->get('http://localhost/spring')->assertRedirect();
    $this->get('http://localhost/plain')->assertRedirect();
    $this->get('http://go.theirs.example/spring')->assertNotFound();
    $this->get('http://go.theirs.example/spring/info')->assertNotFound();
    $this->post('http://go.theirs.example/spring/unlock', ['password' => 'x'])->assertNotFound();
    $this->get('http://go.mine.example/plain')->assertNotFound();
});

test('wrong passwords are limited per visitor', function () {
    $this->link->update(['password' => bcrypt('secret'), 'is_password_protected' => true]);
    $try = fn (string $password, string $ip = '203.0.113.1') => $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->post('/spring/unlock', ['password' => $password]);

    foreach (range(1, 5) as $ignored) {
        $try('wrong')->assertSessionHasErrors(['password' => 'Incorrect password. Please try again.']);
    }
    $try('secret')->assertSessionHasErrors(['password' => 'Too many wrong passwords. Try again in 15 minutes.']);
    $try('secret', '203.0.113.2')->assertRedirect('https://shop.bad.example/login');

    $this->travel(16)->minutes();
    $try('secret')->assertRedirect('https://shop.bad.example/login');
});

test('many clicks from one address do not take a link down', function () {
    $row = ['link_id' => $this->link->id, 'session_hash' => 'x', 'ip_address' => '203.0.113.1', 'clicked_at' => now()];
    DB::table('link_clicks')->insert(array_fill(0, 500, $row));

    app(SpamDetectionService::class)->inspect($this->link, '203.0.113.1');

    expect($this->link->refresh()->is_spam_detected)->toBeFalse();
});
