<?php

use App\Actions\Teams\CreateTeamAction;
use App\Models\User;
use App\Notifications\Teams\TeamInviteNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $this->owner = invitee('owner@example.com');
    $this->team  = app(CreateTeamAction::class)->execute($this->owner, ['name' => 'Acme']);
});

function invitee(string $email, array $data = []): User
{
    $user = User::factory()->create($data + ['ulid' => (string) Str::ulid(), 'is_active' => true, 'email' => $email]);
    $user->assignRole('individual');

    return $user;
}

/** Sends an invitation as the owner and returns the address in the email's button. */
function invite(string $email, string $role = 'member'): string
{
    $url = null;
    test()->actingAs(test()->owner)
        ->post('/app/teams/' . test()->team->ulid . '/invite', ['email' => $email, 'role' => $role])
        ->assertSessionHas('success');

    $user = User::where('email', mb_strtolower($email))->first();
    Notification::assertSentTo($user ?? new AnonymousNotifiable, TeamInviteNotification::class, function ($notification, $channels, $notifiable) use (&$url) {
        $url = $notification->toMail($notifiable)->actionUrl;

        return true;
    });
    auth()->logout();
    session()->flush();

    return $url;
}

test('someone without an account registers and joins', function () {
    $url = invite('New@Example.com', 'admin');

    $this->get($url)->assertOk()->assertSee('Acme')->assertSee('Create an account');
    $this->get('/register?email=new@example.com')->assertSee('value="new@example.com"', false);
    $this->post('/register', [
        'name' => 'New', 'email' => 'new@example.com', 'password' => 'password1', 'password_confirmation' => 'password1', 'account_type' => 'individual',
    ])->assertRedirect($url);

    $this->get($url)->assertSee('Join the team');
    $this->post($url)->assertRedirect("/app/teams/{$this->team->ulid}");
    $this->get("/app/teams/{$this->team->ulid}")->assertOk();

    $user = User::where('email', 'new@example.com')->first();
    expect($this->team->members()->where('user_id', $user->id)->value('role'))->toBe('admin')
        ->and($user->hasVerifiedEmail())->toBeTrue();
});

test('someone with an account signs in, and joins only by accepting, once', function () {
    $user = invitee('ana@example.com', ['password' => 'password1']);
    $url  = invite('ana@example.com');
    $isMember = fn () => $this->team->members()->where('user_id', $user->id)->exists();

    $this->get($url)->assertSee('Sign in to join');
    $this->post($url)->assertRedirect('/login');
    $this->get($url);
    $this->post('/login', ['email' => 'ana@example.com', 'password' => 'password1'])->assertRedirect($url);
    expect($isMember())->toBeFalse();

    $this->post($url);
    expect($isMember())->toBeTrue();

    // A removed member cannot come back with the old link.
    $this->team->members()->where('user_id', $user->id)->delete();
    $this->post($url);
    $this->get($url)->assertStatus(410);
    expect($isMember())->toBeFalse();
});

test('another account cannot use the invitation', function () {
    $url   = invite('ana@example.com');
    $other = invitee('other@example.com');

    $this->actingAs($other)->get($url)->assertOk()->assertSee('other@example.com')->assertDontSee('Join the team');
    $this->post($url);
    expect($this->team->members()->count())->toBe(1);
});

test('expired, cancelled and old-style links say so', function () {
    $url = invite('ana@example.com');
    $this->travel(49)->hours();
    $this->get($url)->assertStatus(410)->assertSee('no longer works');
    $this->travelBack();

    $this->actingAs($this->owner);
    $this->get("/app/teams/{$this->team->ulid}/settings")->assertOk()->assertSee('ana@example.com');
    $this->delete("/app/teams/{$this->team->ulid}/invitations/" . $this->team->invitations()->value('id'))->assertSessionHas('success');
    $this->get($url)->assertStatus(410);

    $this->get("/app/teams/{$this->team->ulid}/invitations/accept?email=ana@example.com")->assertStatus(410)->assertSee('no longer works');
});

test('a member cannot be invited again, and only managers can cancel', function () {
    $member = invitee('ana@example.com');
    $this->team->members()->create(['user_id' => $member->id, 'role' => 'member', 'joined_at' => now()]);

    $this->actingAs($this->owner)->post("/app/teams/{$this->team->ulid}/invite", ['email' => 'ANA@example.com'])->assertSessionHasErrors('email');

    invite('bo@example.com');
    $id = $this->team->invitations()->value('id');
    $this->actingAs($member)->delete("/app/teams/{$this->team->ulid}/invitations/{$id}")->assertForbidden();
});
