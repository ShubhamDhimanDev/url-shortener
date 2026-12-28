<?php

use App\Models\Link;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Http;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    Http::preventStrayRequests();
    config(['services.web_risk.key' => 'test-key']);

    $this->user = User::factory()->create(['is_active' => true]);
    $this->user->assignRole('individual');
    $this->actingAs($this->user);
    $this->create = fn (string $url = 'https://bad.example/a?b=1&c=2') => $this->post('/app/links', ['destination_url' => $url]);
});

test('a destination that Google lists is refused when creating and editing', function () {
    $link = Link::create(['user_id' => $this->user->id, 'short_code' => 'spring', 'destination_url' => 'https://example.com']);
    Http::fake(['webrisk.googleapis.com/*' => Http::response(['threat' => ['threatTypes' => ['SOCIAL_ENGINEERING']]])]);

    ($this->create)()->assertSessionHas('error');
    $this->get('/app/links/create')->assertSee('may be unsafe')->assertSee('Advisory provided by Google')->assertSee('https://www.antiphishing.org');
    $this->put("/app/links/{$link->ulid}", ['destination_url' => 'https://bad.example'])->assertSessionHas('error');

    expect(Link::pluck('destination_url')->all())->toBe(['https://example.com']);
    Http::assertSent(fn ($request) => $request->hasHeader('X-Goog-Api-Key', 'test-key')
        && ! str_contains($request->url(), 'test-key')
        && str_ends_with($request->url(), 'threatTypes=MALWARE&threatTypes=SOCIAL_ENGINEERING&threatTypes=UNWANTED_SOFTWARE&uri=https%3A%2F%2Fbad.example%2Fa%3Fb%3D1%26c%3D2'));
});

test('a safe destination passes, and saving a link without changing it asks nothing', function () {
    Http::fake(['webrisk.googleapis.com/*' => Http::response([])]);

    ($this->create)()->assertSessionHas('success');
    $link = Link::sole();
    $this->put("/app/links/{$link->ulid}", ['destination_url' => $link->destination_url, 'title' => 'New'])->assertSessionHas('success');

    Http::assertSentCount(1);
});

test('links can still be made when Google cannot be asked', function (Closure $answer) {
    Http::fake(['webrisk.googleapis.com/*' => $answer]);

    ($this->create)()->assertSessionHas('success');
})->with([
    'wrong key' => [fn () => Http::response(['error' => ['message' => 'API key not valid']], 400)],
    'no answer' => [fn () => throw new Illuminate\Http\Client\ConnectionException('timeout')],
]);

test('without a key nothing is sent, and the privacy policy mentions Google only when it is on', function () {
    $this->get('/privacy-policy')->assertSee('Google Web Risk');

    config(['services.web_risk.key' => null]);
    Http::fake();

    ($this->create)()->assertSessionHas('success');
    Http::assertNothingSent();
    $this->get('/privacy-policy')->assertDontSee('Google Web Risk');
});
