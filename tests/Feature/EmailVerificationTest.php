<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);

    $this->user = User::factory()->unverified()->create(['ulid' => (string) Str::ulid(), 'is_active' => true, 'email' => 'typo@example.com']);
});

test('every signed-in customer route needs a verified email, except the verification ones', function () {
    $open = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array('auth', $route->gatherMiddleware()) || str_starts_with($route->uri(), 'app'))
        ->reject(fn ($route) => in_array('verified', $route->gatherMiddleware()) || in_array('role:super_admin', $route->gatherMiddleware()))
        ->map(fn ($route) => $route->getName() ?? $route->uri())->sort()->values()->all();

    expect($open)->toBe([
        'app/teams/{ulid}/invitations/accept', // only says that the old link no longer works
        'invitations.accept',                  // the emailed link proves the address
        'logout',
        'super-admin.impersonate.stop',
        'verification.change-email', 'verification.notice', 'verification.send', 'verification.verify',
    ]);
});

test('an unverified customer is sent to the verification page and nothing is saved', function () {
    $this->actingAs($this->user);

    foreach (['/app', '/app/links', '/app/profile', '/app/teams', '/app/billing'] as $path) {
        $this->get($path)->assertRedirect('/email/verify');
    }
    $this->post('/app/links', ['destination_url' => 'https://example.com'])->assertRedirect('/email/verify');
    $this->post('/app/teams', ['name' => 'Acme'])->assertRedirect('/email/verify');

    expect($this->user->links()->count())->toBe(0)->and($this->user->teams()->count())->toBe(0);
});

test('a mistyped address can be corrected, and only the new link works', function () {
    Notification::fake();
    $link = fn () => URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $this->user->id, 'hash' => sha1($this->user->email)]);
    $oldLink = $link();

    $this->actingAs($this->user)->put('/email/verify', ['email' => 'right@example.com'])->assertRedirect('/email/verify');
    $this->get('/email/verify')->assertSee('We sent a new link to right@example.com.');
    Notification::assertSentTo($this->user, VerifyEmail::class);

    $this->user->refresh();
    $this->get($oldLink)->assertForbidden();
    $this->get($link())->assertRedirect('/app');
    $this->get('/app')->assertOk()->assertSee('Your email address is verified.');

    // Once verified, the address is changed in the profile instead.
    $this->put('/email/verify', ['email' => 'other@example.com'])->assertRedirect('/app');
    expect($this->user->refresh()->email)->toBe('right@example.com');
});

test('an address that belongs to someone else is refused', function () {
    User::factory()->create(['email' => 'taken@example.com', 'is_active' => true]);

    $this->actingAs($this->user)->put('/email/verify', ['email' => 'taken@example.com'])->assertSessionHasErrors('email');

    expect($this->user->refresh()->email)->toBe('typo@example.com');
});

test('the link can be sent again', function () {
    Notification::fake();

    $this->actingAs($this->user)->post('/email/verification-notification')->assertRedirect('/email/verify');

    Notification::assertSentTo($this->user, VerifyEmail::class);
});

test('a mail server problem is explained instead of breaking the page', function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

    $this->actingAs($this->user)->post('/email/verification-notification')
        ->assertRedirect('/email/verify')
        ->assertSessionHas('error');
});

test('changing the address in the profile sends a link to the new one', function () {
    Notification::fake();
    $this->user->markEmailAsVerified();

    $this->actingAs($this->user)->put('/app/profile', ['name' => 'Ana', 'email' => 'new@example.com'])->assertRedirect('/email/verify');

    Notification::assertSentTo($this->user, VerifyEmail::class);
    $this->get('/app')->assertRedirect('/email/verify');
});

test('a super admin can stop impersonating an unverified customer', function () {
    $admin = User::factory()->create(['ulid' => (string) Str::ulid(), 'is_active' => true]);
    $admin->syncRoles(['super_admin']);

    $this->actingAs($admin)->post(route('super-admin.impersonate', $this->user));
    $this->get('/app')->assertRedirect('/email/verify');
    $this->get('/email/verify')->assertOk()->assertSee('Stop impersonating');

    $this->delete(route('super-admin.impersonate.stop'))->assertRedirect(route('super-admin.users.index'));
    $this->assertAuthenticatedAs($admin);
});
