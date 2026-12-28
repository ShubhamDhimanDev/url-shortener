<?php

use App\Actions\Subscriptions\CreateSubscriptionAction;
use App\Actions\Teams\CreateTeamAction;
use App\Contracts\PaymentGatewayInterface;
use App\Events\Subscriptions\SubscriptionCancelled;
use App\Events\Subscriptions\SubscriptionCreated;
use App\Models\Link;
use App\Models\Plan;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
});

function signUp(array $extra = []): User
{
    test()->post('/register', $extra + [
        'name' => 'Asha', 'email' => 'asha@example.com', 'account_type' => 'individual', 'terms' => '1',
        'password' => 'Str0ng-pass-word!', 'password_confirmation' => 'Str0ng-pass-word!',
    ])->assertSessionHasNoErrors()->assertRedirect('/app');

    $user = User::firstWhere('email', 'asha@example.com');
    $user->markEmailAsVerified();

    return $user;
}

function makeLinks(User $user, int $count): void
{
    foreach (range(1, $count) as $i) {
        Link::create(['user_id' => $user->id, 'short_code' => "link-{$i}", 'destination_url' => 'https://example.com']);
    }
}

test('a new account is on the Free plan and stops at 20 links a month', function () {
    Event::fake([SubscriptionCreated::class]);
    $user = signUp();

    expect($user->activePlan()->slug)->toBe('free');
    Event::assertNotDispatched(SubscriptionCreated::class);

    makeLinks($user, 19);
    $this->actingAs($user)->post('/app/links', ['destination_url' => 'https://example.com'])->assertSessionHas('success');
    $this->post('/app/links', ['destination_url' => 'https://example.com'])->assertRedirect()->assertSessionHas('error');

    expect($user->links()->count())->toBe(20);
    $this->get('/app')->assertOk()->assertSee('of 20')->assertSee('0 links left');

    $this->travelTo(now()->addMonthNoOverflow()->startOfMonth()->addDay());
    $this->post('/app/links', ['destination_url' => 'https://example.com'])->assertSessionHas('success');
});

test('a team made at sign-up or later has the Free limit too', function () {
    $user = signUp(['account_type' => 'team', 'team_name' => 'Studio']);

    expect($user->teams()->first()->monthlyLinkLimit())->toBe(20)
        ->and(app(CreateTeamAction::class)->execute($user, ['name' => 'Second'])->monthlyLinkLimit())->toBe(20);
});

test('the Free plan cannot be cancelled to get around the limit', function () {
    $user = signUp();

    $this->actingAs($user)->post('/app/billing/cancel')->assertSessionHas('error');
    $this->get('/app/billing')->assertOk()->assertDontSee('Cancel plan');

    expect($user->fresh()->monthlyLinkLimit())->toBe(20);
});

test('upgrading lifts the limit without a cancellation email, and cancelling returns to Free', function () {
    Event::fake([SubscriptionCancelled::class]);
    $this->mock(PaymentGatewayInterface::class)
        ->shouldReceive('createCustomer')->andReturn([])
        ->shouldNotReceive('cancelSubscription');

    $user = signUp();
    $pro  = app(CreateSubscriptionAction::class)->execute($user, Plan::firstWhere('slug', 'pro'));

    expect($user->fresh()->monthlyLinkLimit())->toBe(500);
    Event::assertNotDispatched(SubscriptionCancelled::class);

    $pro->update(['status' => 'cancelled', 'ends_at' => now()->addWeek()]);
    expect($user->fresh()->monthlyLinkLimit())->toBe(500);

    $this->travel(2)->weeks();
    expect($user->fresh()->monthlyLinkLimit())->toBe(20);
});

test('the migration moves older accounts and teams to Free and leaves others alone', function () {
    $user  = User::factory()->create(['is_active' => true]);
    $team  = Team::create(['name' => 'Old team', 'slug' => 'old-team', 'owner_id' => $user->id]);
    $pro   = User::factory()->create(['is_active' => true]);
    $admin = User::firstWhere('email', 'admin@platform.test');
    $pro->subscriptions()->create(['plan_id' => Plan::firstWhere('slug', 'pro')->id, 'status' => 'active']);

    expect($user->monthlyLinkLimit())->toBeNull();

    $migration = require database_path('migrations/2026_12_28_081000_move_accounts_without_a_plan_to_free.php');
    $migration->up();
    $migration->up();

    expect($user->fresh()->monthlyLinkLimit())->toBe(20)
        ->and($user->subscriptions()->count())->toBe(1)
        ->and($team->fresh()->monthlyLinkLimit())->toBe(20)
        ->and($pro->fresh()->monthlyLinkLimit())->toBe(500)
        ->and($admin->fresh()->monthlyLinkLimit())->toBeNull();
});
