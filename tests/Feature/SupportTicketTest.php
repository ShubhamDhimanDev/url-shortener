<?php

use App\Models\Link;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\Support\TicketAnsweredNotification;
use App\Notifications\Support\TicketNeedsAnswerNotification;
use App\Services\SpamDetectionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $this->user  = User::factory()->create(['is_active' => true])->assignRole('individual');
    $this->admin = User::factory()->create(['is_active' => true])->assignRole('super_admin');
    $this->link  = Link::create([
        'user_id' => $this->user->id, 'short_code' => 'spring', 'destination_url' => 'https://shop.bad.example/sale',
    ]);
    $this->spam = app(SpamDetectionService::class);

    $this->send = function (array $data = []) {
        $this->actingAs($this->user)->post('/app/support', $data + [
            'topic' => 'blocked', 'url' => 'http://localhost/spring', 'subject' => 'Wrongly blocked', 'message' => 'It is my shop.',
        ])->assertSessionHasNoErrors();

        return SupportTicket::latest('id')->first();
    };
});

test('a customer asks for a review and an admin allows the website', function () {
    $this->spam->saveWebsites('blocklist', 'bad.example');
    $this->actingAs($this->user)->get("/app/links/{$this->link->ulid}")->assertSee('Ask for a review');
    $this->get('/app/support/create?url=http://localhost/spring')->assertOk()->assertSee('value="http://localhost/spring"', false);

    $ticket = ($this->send)();
    expect($ticket->link_id)->toBe($this->link->id);
    Notification::assertSentTo($this->admin, TicketNeedsAnswerNotification::class);
    $this->get("/app/support/{$ticket->ulid}")->assertOk()->assertSee('It is my shop.')->assertSee('Waiting for us');
    $this->get('/spring')->assertStatus(410);

    $this->actingAs($this->admin)->get('/super-admin/tickets')->assertOk()->assertSee('Wrongly blocked')->assertSee('Tickets (1)');
    $this->get("/super-admin/tickets/{$ticket->ulid}")->assertOk()->assertSee('Allow this website');
    $this->post("/super-admin/tickets/{$ticket->ulid}/allow", ['address' => 'https://shop.bad.example/sale'])->assertSessionHas('success');

    expect($ticket->refresh()->status)->toBe('closed')
        ->and($this->spam->websites('allowlist'))->toBe(['shop.bad.example']);
    Notification::assertSentTo($this->user, TicketAnsweredNotification::class);
    $this->get('/spring')->assertRedirect('https://shop.bad.example/sale');
    $this->actingAs($this->user)->get("/app/support/{$ticket->ulid}")->assertSee('removed the block')->assertSee('Not blocked');
});

test('allowing a link that was blocked by hand does not allow its website', function () {
    $this->link->update(['is_spam_detected' => true]);
    $ticket = ($this->send)();
    $this->get('/spring')->assertStatus(410);

    $this->actingAs($this->admin)->get("/super-admin/tickets/{$ticket->ulid}")->assertSee('Unblock this link');
    $this->post("/super-admin/tickets/{$ticket->ulid}/allow", ['address' => $this->link->destination_url, 'message' => 'All good now.']);

    expect($this->link->refresh()->is_spam_detected)->toBeFalse()
        ->and($this->spam->websites('allowlist'))->toBe([])
        ->and($ticket->messages()->get()->last()->body)->toBe('All good now.');
    $this->get('/spring')->assertRedirect();
});

test('an admin cannot allow an address that changed after they opened the ticket', function () {
    $this->link->update(['is_spam_detected' => true]);
    $ticket = ($this->send)();
    $this->link->update(['destination_url' => 'https://worse.example']);

    $this->actingAs($this->admin)
        ->post("/super-admin/tickets/{$ticket->ulid}/allow", ['address' => 'https://shop.bad.example/sale'])
        ->assertSessionHas('error');

    expect($this->link->refresh()->is_spam_detected)->toBeTrue()->and($ticket->refresh()->status)->toBe('open');
});

test('a refused website leads to a ticket for that website', function () {
    $this->spam->saveWebsites('blocklist', 'bad.example');

    $this->actingAs($this->user)->from('/app/links/create')->followingRedirects()
        ->post('/app/links', ['destination_url' => 'https://bad.example/x'])
        ->assertSee('Ask us to check it')->assertSee('url=https%3A%2F%2Fbad.example%2Fx', false);
    $this->from('/app/links/create')->post('/app/links', ['destination_url' => 'http://localhost/x'])
        ->assertSessionHas('error')->assertSessionMissing('blocked_url');

    $ticket = ($this->send)(['url' => 'bad.example/x']);
    expect($ticket->link_id)->toBeNull()->and($ticket->url)->toBe('https://bad.example/x');

    $this->actingAs($this->admin)->post("/super-admin/tickets/{$ticket->ulid}/allow", ['address' => $ticket->url])->assertSessionHas('success');
    $this->actingAs($this->user)->post('/app/links', ['destination_url' => 'https://bad.example/x'])->assertSessionHas('success');
});

test('the same address gets one open ticket', function () {
    $first = ($this->send)();
    ($this->send)();
    expect(SupportTicket::count())->toBe(1);

    $first->update(['status' => 'closed']);
    ($this->send)();
    ($this->send)(['url' => 'https://other.example']);
    expect(SupportTicket::count())->toBe(3);
});

test('a ticket can be a question, with replies on both sides', function () {
    $ticket = ($this->send)(['topic' => 'question', 'url' => 'https://ignored.example', 'message' => '<b>How?</b>']);
    expect($ticket->url)->toBeNull();
    $this->post("/app/support/{$ticket->ulid}/reply", ['message' => 'Anyone there?']);
    Notification::assertSentToTimes($this->admin, TicketNeedsAnswerNotification::class, 1);

    $reply = "/super-admin/tickets/{$ticket->ulid}/reply";
    $this->actingAs($this->admin)->get("/super-admin/tickets/{$ticket->ulid}")->assertOk()->assertSee('&lt;b&gt;How?', false);
    $this->post($reply, ['message' => ''])->assertSessionHasErrors('message');
    $this->post($reply, ['message' => 'Like this.'])->assertSessionHas('success');
    expect($ticket->refresh()->status)->toBe('answered');
    $this->post($reply, ['message' => '', 'close' => '1'])->assertSessionHas('success');
    expect($ticket->refresh()->status)->toBe('closed');
    Notification::assertSentToTimes($this->user, TicketAnsweredNotification::class, 1);

    $this->actingAs($this->user)->post("/app/support/{$ticket->ulid}/reply", ['message' => 'One more thing']);
    expect($ticket->refresh()->status)->toBe('open');
    Notification::assertSentToTimes($this->admin, TicketNeedsAnswerNotification::class, 2);
});

test('customers see only their own tickets and links', function () {
    $ticket = ($this->send)();
    $other  = User::factory()->create(['is_active' => true])->assignRole('individual');

    $this->actingAs($other)->get("/app/support/{$ticket->ulid}")->assertNotFound();
    $this->post("/app/support/{$ticket->ulid}/reply", ['message' => 'x'])->assertNotFound();
    $this->get('/app/support')->assertOk()->assertDontSee('Wrongly blocked');
    $this->get('/super-admin/tickets')->assertForbidden();
    $this->post("/super-admin/tickets/{$ticket->ulid}/allow", ['address' => 'x'])->assertForbidden();

    $this->post('/app/support', ['topic' => 'blocked', 'url' => 'http://localhost/spring', 'subject' => 'x', 'message' => 'x']);
    expect(SupportTicket::latest('id')->first()->link_id)->toBeNull();
});

test('a blocked ticket needs an address', function (string $url) {
    $this->actingAs($this->user)
        ->post('/app/support', ['topic' => 'blocked', 'url' => $url, 'subject' => 'x', 'message' => 'x'])
        ->assertSessionHasErrors('url');
})->with(['', 'javascript://example.com/%0Aalert(1)', 'not a url']);

test('the emails open the ticket', function () {
    $ticket = ($this->send)();

    expect((new TicketNeedsAnswerNotification($ticket))->toMail($this->admin)->actionUrl)->toEndWith("/super-admin/tickets/{$ticket->ulid}")
        ->and((new TicketAnsweredNotification($ticket))->toMail($this->user)->actionUrl)->toEndWith("/app/support/{$ticket->ulid}");
});
