<?php

use App\Models\ActivityLog;
use App\Models\Domain;
use App\Models\Link;
use App\Models\LinkTag;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $this->user   = User::factory()->create(['is_active' => true, 'password' => 'password1']);
    $this->link   = Link::create(['user_id' => $this->user->id, 'short_code' => 'mine', 'destination_url' => 'https://example.com']);
    $this->domain = Domain::create(['user_id' => $this->user->id, 'domain' => 'go.example.com']);
    $this->tag    = LinkTag::create(['user_id' => $this->user->id, 'name' => 'Spring', 'slug' => 'spring']);
    $this->actingAs($this->user);
});

test('sign-up does not ask for an account type and always makes an individual account', function () {
    auth()->logout();

    $this->get('/register')->assertOk()->assertDontSee('account_type')->assertDontSee('Team name');
    $this->post('/register', [
        'name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'password1', 'password_confirmation' => 'password1',
        'account_type' => 'team', 'team_name' => 'Studio', // a form opened before the change
    ])->assertSessionHasNoErrors()->assertRedirect('/app');

    expect(User::firstWhere('email', 'asha@example.com')->getRoleNames()->all())->toBe(['individual'])
        ->and(Team::count())->toBe(0);
});

test('upgrading moves links, domains and tags of this customer only', function () {
    $other = Link::create(['user_id' => User::factory()->create()->id, 'short_code' => 'other', 'destination_url' => 'https://example.com']);

    $this->get('/app/profile')->assertSee('Upgrade to a team');
    $this->get('/app/teams')->assertSee('Upgrade to a team');
    $this->get('/app/teams/create')->assertSee('Move my 1 link and 1 domain to the team');
    $this->post('/app/teams', ['name' => 'Studio', 'move_links' => '1'])->assertSessionHas('success', 'Studio is ready, with your 1 link.');

    $team = $this->user->teams()->sole();
    expect($this->link->fresh()->team_id)->toBe($team->id)
        ->and($this->domain->fresh()->team_id)->toBe($team->id)
        ->and($this->tag->fresh()->team_id)->toBe($team->id)
        ->and($other->fresh()->team_id)->toBeNull()
        ->and($this->user->fresh()->hasRole('team_owner'))->toBeTrue();

    expect(ActivityLog::latest('id')->take(2)->pluck('description')->all())->toBe(['Moved 1 link and 1 domain to team Studio', 'Created team Studio']);

    $this->get('/app/links')->assertSee('mine');
    $this->get('/app/profile')->assertSee('You own Studio.')->assertDontSee('Upgrade to a team');
});

test('without the tick the links stay personal', function () {
    $this->post('/app/teams', ['name' => 'Studio'])->assertSessionHas('success', 'Studio is ready.');

    expect($this->link->fresh()->team_id)->toBeNull();
});

test('a second team cannot take the personal links', function () {
    $this->post('/app/teams', ['name' => 'Studio']);

    $this->get('/app/teams/create')->assertSee('Create a team')->assertDontSee('move_links');
    $this->post('/app/teams', ['name' => 'Second', 'move_links' => '1']);

    expect($this->link->fresh()->team_id)->toBeNull();
});

test('signing in opens the workspace used last', function () {
    $signIn = function () {
        $this->post('/logout');
        $this->post('/login', ['email' => $this->user->email, 'password' => 'password1'])->assertRedirect('/app');
    };

    $this->post('/app/teams', ['name' => 'Studio', 'move_links' => '1']);
    $team = $this->user->teams()->sole();

    $signIn();
    expect(session('active_team_id'))->toBe($team->id);
    $this->get('/app/links')->assertSee('mine');

    $this->post('/app/teams/switch-context', ['team_id' => '']);
    $signIn();
    expect(session('active_team_id'))->toBeNull();

    $this->post('/app/teams/switch-context', ['team_id' => $team->id]);
    $team->delete();
    $signIn();
    expect(session('active_team_id'))->toBeNull();
});

test('an impersonating super admin sees the customer workspace without changing it', function () {
    $this->post('/app/teams', ['name' => 'Studio']);
    $team = $this->user->teams()->sole();

    $this->actingAs(User::firstWhere('email', 'admin@platform.test'))
        ->post(route('super-admin.impersonate', $this->user))->assertRedirect('/app');
    expect(session('active_team_id'))->toBe($team->id);

    $this->post('/app/teams/switch-context', ['team_id' => '']);
    expect(session('active_team_id'))->toBeNull()
        ->and($this->user->fresh()->current_team_id)->toBe($team->id);
});
