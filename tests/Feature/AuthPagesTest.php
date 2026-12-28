<?php

use App\Models\Link;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

// Creating a user assigns the "individual" role, so the roles have to exist.
beforeEach(fn () => $this->seed(PermissionsSeeder::class));

function makeLink(array $attributes = []): Link
{
    return Link::create([
        'user_id' => User::factory()->create()->id,
        'short_code' => 'abc123',
        'destination_url' => 'https://example.com/page',
        'is_active' => true,
        ...$attributes,
    ]);
}

test('sign-in pages load', function (string $path, string $heading) {
    $this->get($path)->assertOk()->assertSee($heading);
})->with([
    ['/login', 'Sign in'],
    ['/register', 'Create your account'],
    ['/forgot-password', 'Reset your password'],
    ['/reset-password/some-token?email=me@example.com', 'me@example.com'],
    ['/account-suspended', 'Your account is suspended'],
]);

test('the verify email page shows the address', function () {
    $user = User::factory()->unverified()->create(['is_active' => true]);

    $this->actingAs($user)->get('/email/verify')->assertOk()->assertSee($user->email);
});

test('ticking "keep me signed in" is accepted', function () {
    $this->get('/login')->assertSee('name="remember" value="1"', false);

    $user = User::factory()->create(['is_active' => true]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => '1'])
        ->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
});

test('register keeps the chosen account type after an error', function () {
    $this->from('/register')->followingRedirects()
        ->post('/register', ['account_type' => 'team', 'name' => 'Sam'])
        ->assertSee('A team name is required when registering a team account.')
        ->assertSee("accountType: 'team'", false)
        ->assertSee('value="Sam"', false);
});

test('an account type that was tampered with never reaches the script', function () {
    $this->from('/register')->followingRedirects()
        ->post('/register', ['account_type' => "'+alert(1)+'"])
        ->assertSee("accountType: 'individual'", false)
        ->assertDontSee('alert(1)', false);
});

test('a protected link asks for its password', function () {
    Queue::fake();
    makeLink(['is_password_protected' => true, 'password' => Hash::make('open-sesame')]);

    $this->get('/abc123')
        ->assertOk()
        ->assertSee('This link needs a password')
        ->assertSee(route('redirect.unlock', 'abc123'), false);

    $this->from('/abc123')->followingRedirects()
        ->post('/abc123/unlock', ['password' => 'wrong'])
        ->assertSee('Incorrect password. Please try again.');

    $this->post('/abc123/unlock', ['password' => 'open-sesame'])
        ->assertRedirect('https://example.com/page');
});

test('a short link redirects temporarily, so browsers do not remember it', function () {
    Queue::fake();
    makeLink();

    $this->get('/abc123')->assertStatus(302)->assertRedirect('https://example.com/page');
});

test('the other error pages render', function (int $status, string $heading) {
    Route::get('/test/error', fn () => abort($status));

    $this->get('/test/error')->assertStatus($status)->assertSee($heading);
})->with([
    [403, 'You do not have access to this page'],
    [419, 'This page was open for too long'],
    [429, 'Too many attempts'],
    [500, 'Something went wrong'],
    [503, 'Down for maintenance'],
]);

test('the home page shows the plans from the database', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get(route('home'))->assertOk()->assertSee('₹499')->assertSee('20 new links per month');
});
