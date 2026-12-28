<?php

use App\Models\Link;
use App\Models\Plan;
use App\Models\User;
use App\Notifications\Contact\ContactMessageNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

function contactMessage(array $changes = []): array
{
    return array_merge([
        'name'    => 'Asha',
        'email'   => 'asha@example.com',
        'topic'   => 'question',
        'message' => 'Does it <b>work</b> with *my* domain?',
    ], $changes);
}

test('public pages open', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['features', 'pricing', 'help', 'about', 'contact', 'privacy', 'terms']);

test('the pricing page shows the plans from the database', function () {
    $this->seed(DatabaseSeeder::class);
    Plan::where('slug', 'pro')->update(['price_monthly' => 777]);
    Plan::where('slug', 'business')->update(['is_public' => false]);

    $this->get(route('pricing'))
        ->assertSee('₹777')
        ->assertSee('500 new links per month')
        ->assertSee('14-day trial')
        ->assertDontSee('Business');
});

test('a contact message goes to the contact address', function () {
    Notification::fake();

    $this->post(route('contact.send'), contactMessage())->assertRedirect(route('contact'))->assertSessionHas('success');

    Notification::assertSentOnDemand(ContactMessageNotification::class, function ($notification, $channels, $notifiable) {
        $mail = $notification->toMail($notifiable);

        return $notifiable->routes['mail'] === config('site.contact_email')
            && $mail->replyTo === [['asha@example.com', 'Asha']]
            && str_contains(view($mail->view['text'], $mail->viewData)->render(), 'Does it <b>work</b> with *my* domain?');
    });
});

test('a report needs the reported link', function () {
    Notification::fake();

    $this->post(route('contact.send'), contactMessage(['topic' => 'abuse']))->assertSessionHasErrors('link');

    Notification::assertNothingSent();
});

test('a message from a bot is dropped', function () {
    Notification::fake();

    $this->post(route('contact.send'), contactMessage(['website' => 'https://spam.example']))->assertRedirect(route('contact'));

    Notification::assertNothingSent();
});

test('unknown and paused links explain themselves', function () {
    $this->seed(DatabaseSeeder::class);
    $user = User::factory()->create(['ulid' => (string) Str::ulid()]);
    Link::create(['user_id' => $user->id, 'short_code' => 'paused', 'destination_url' => 'https://example.com', 'is_active' => false]);

    $this->get('/nothing-here')->assertNotFound()->assertSee('There is no page or short link at this address');
    $this->get('/paused')->assertStatus(410)->assertSee('This link is no longer available');
});

test('a slug cannot take the address of a page', function (string $slug, bool $allowed) {
    $this->seed(DatabaseSeeder::class);
    Notification::fake();
    $user = User::factory()->create(['ulid' => (string) Str::ulid(), 'is_active' => true]);
    $user->assignRole('individual');

    $response = $this->actingAs($user)->post(route('app.links.store'), ['destination_url' => 'https://example.com', 'short_code' => $slug]);

    $allowed ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('short_code');
    expect(Link::where('short_code', $slug)->exists())->toBe($allowed);
})->with([['pricing', false], ['login', false], ['spring-sale', true]]);
