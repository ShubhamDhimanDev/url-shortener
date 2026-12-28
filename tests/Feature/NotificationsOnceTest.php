<?php

use App\Actions\Links\CreateLinkAction;
use App\Actions\Subscriptions\CancelSubscriptionAction;
use App\Events\Links\LinkCreated;
use App\Models\Plan;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Admin\NewUserRegisteredNotification;
use App\Notifications\Auth\WelcomeNotification;
use App\Notifications\Subscriptions\PaymentFailedNotification;
use App\Notifications\Subscriptions\RenewalReceiptNotification;
use App\Notifications\Subscriptions\SubscriptionCancelledNotification;
use App\Notifications\Subscriptions\SubscriptionConfirmedNotification;
use App\Notifications\Teams\TeamInviteNotification;
use App\Providers\EventServiceProvider;
use App\Services\Payment\Drivers\RazorpayDriver;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
});

test('signing up sends one welcome email and tells each super admin once', function () {
    $this->post('/register', [
        'name' => 'Nia', 'email' => 'nia@example.com', 'password' => 'password1', 'password_confirmation' => 'password1', 'account_type' => 'individual',
    ])->assertSessionHasNoErrors();

    Notification::assertSentToTimes(User::firstWhere('email', 'nia@example.com'), WelcomeNotification::class, 1);
    Notification::assertSentToTimes(User::role('super_admin')->first(), NewUserRegisteredNotification::class, 1);
});

test('a team invitation is sent once', function () {
    $owner = User::factory()->create(['is_active' => true]);
    $team  = Team::create(['name' => 'Shop', 'slug' => 'shop', 'owner_id' => $owner->id, 'is_active' => true]);
    $this->actingAs($owner)->post("/app/teams/{$team->ulid}/invite", ['email' => 'new@example.com', 'role' => 'member'])->assertSessionHasNoErrors();

    Notification::assertSentOnDemandTimes(TeamInviteNotification::class, 1);
});

test('cancelling a plan sends one email', function () {
    $user = User::factory()->create(['is_active' => true]);
    $plan = Plan::firstWhere('slug', 'pro');
    app(CancelSubscriptionAction::class)->execute($user->subscriptions()->create(['plan_id' => $plan->id, 'gateway' => 'razorpay', 'status' => 'active']));

    Notification::assertSentToTimes($user, SubscriptionCancelledNotification::class, 1);
});

test('a new link is announced once', function () {
    $user = User::factory()->create(['is_active' => true]);
    Event::fake([LinkCreated::class]);
    app(CreateLinkAction::class)->execute($user, null, ['destination_url' => 'https://shop.example']);

    Event::assertDispatchedTimes(LinkCreated::class, 1);
});

test('every listener is registered exactly once', function () {
    $listen = (new ReflectionProperty(EventServiceProvider::class, 'listen'))->getValue(app()->getProvider(EventServiceProvider::class));
    $raw    = app('events')->getRawListeners();

    foreach ($listen as $event => $listeners) {
        $registered = array_map(fn ($listener) => is_string($listener) ? explode('@', $listener)[0] : null, $raw[$event] ?? []);
        foreach ($listeners as $listener) {
            expect(array_count_values(array_filter($registered))[$listener] ?? 0)->toBe(1, "$listener for $event");
        }
    }
});

test('no listener file is left out of the event map', function () {
    $listen = (new ReflectionProperty(EventServiceProvider::class, 'listen'))->getValue(app()->getProvider(EventServiceProvider::class));
    $files  = collect(Illuminate\Support\Facades\File::allFiles(app_path('Listeners')))
        ->map(fn ($file) => 'App\\Listeners\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname()));

    expect($files->diff(collect($listen)->flatten())->values()->all())->toBe([]);
});

test('a payment webhook sends each email once', function (string $event, string $from, array $sent) {
    config(['payment.gateways.razorpay' => ['key' => 'k', 'secret' => 's', 'webhook_secret' => 'w']]);
    $user = User::factory()->create(['is_active' => true]);
    $user->subscriptions()->create([
        'plan_id' => Plan::firstWhere('slug', 'pro')->id, 'gateway' => 'razorpay', 'gateway_subscription_id' => 'sub_1', 'status' => $from,
    ]);

    $payload = ['event' => $event, 'payload' => [
        'subscription' => ['entity' => ['id' => 'sub_1']],
        'payment'      => ['entity' => ['subscription_id' => 'sub_1']],
    ]];
    app(RazorpayDriver::class)->handleWebhook(Request::create('/', 'POST', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($payload)));

    foreach ([SubscriptionConfirmedNotification::class, RenewalReceiptNotification::class, SubscriptionCancelledNotification::class, PaymentFailedNotification::class] as $notification) {
        Notification::assertSentToTimes($user, $notification, in_array($notification, $sent) ? 1 : 0);
    }
})->with([
    'trial becomes active'           => ['subscription.activated', 'trialing', [SubscriptionConfirmedNotification::class]],
    'already active'                 => ['subscription.activated', 'active', []],
    'normal renewal'                 => ['subscription.charged', 'active', [RenewalReceiptNotification::class]],
    'late payment comes through'     => ['subscription.charged', 'past_due', [RenewalReceiptNotification::class]],
    'first charge after a trial'     => ['subscription.charged', 'trialing', [SubscriptionConfirmedNotification::class, RenewalReceiptNotification::class]],
    'cancelled at the gateway'       => ['subscription.cancelled', 'active', [SubscriptionCancelledNotification::class]],
    'cancelled in the app before'    => ['subscription.cancelled', 'cancelled', []],
    'payment failed'                 => ['payment.failed', 'active', [PaymentFailedNotification::class]],
]);
