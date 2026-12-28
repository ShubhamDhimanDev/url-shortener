<?php

use App\Jobs\RecordLinkClickJob;
use App\Models\Link;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    Queue::fake([RecordLinkClickJob::class]);

    $this->user = User::factory()->create(['ulid' => (string) Str::ulid(), 'is_active' => true]);
    $this->user->assignRole('individual');
});

function redirectLink(array $data): Link
{
    return Link::create($data + ['user_id' => test()->user->id, 'short_code' => 'spring', 'destination_url' => 'https://example.com/']);
}

test('UTM tags land where the destination can read them', function (string $address, string $expected) {
    redirectLink(['destination_url' => $address, 'utm_source' => 'news letter', 'utm_medium' => 'email']);

    $this->get('/spring')->assertRedirect($expected);
})->with([
    'plain'            => ['https://example.com/a', 'https://example.com/a?utm_source=news+letter&utm_medium=email'],
    'query'            => ['https://example.com/a?b=%20c&d[]=1', 'https://example.com/a?b=%20c&d[]=1&utm_source=news+letter&utm_medium=email'],
    'fragment'         => ['https://example.com/a#part', 'https://example.com/a?utm_source=news+letter&utm_medium=email#part'],
    'query + fragment' => ['https://example.com/a?b=c#/x?y=z', 'https://example.com/a?b=c&utm_source=news+letter&utm_medium=email#/x?y=z'],
    'same tag set'     => ['https://example.com/a?utm_source=old&b=c', 'https://example.com/a?b=c&utm_source=news+letter&utm_medium=email'],
]);

test('an address without UTM tags is passed on unchanged', function () {
    redirectLink(['destination_url' => 'https://example.com/?a=1&&b=2#x?y']);

    $this->get('/spring')->assertRedirect('https://example.com/?a=1&&b=2#x?y');
});

test('a link with trackers keeps the address intact and safe', function () {
    redirectLink(['destination_url' => 'https://example.com/?a=1&b=</script>"\'', 'meta_pixel_id' => '123', 'google_tag_id' => 'G-1']);

    $html = $this->get('/spring')->assertOk()->getContent();

    preg_match("/location\.replace\('(.*)'\);<\/script>/", $html, $match);
    expect(json_decode('"' . $match[1] . '"'))->toBe('https://example.com/?a=1&b=</script>"\'')
        ->and($html)->toContain("fbq('init', '123')")->toContain("gtag('config','G-1')");
});

test('a click records the UTM tags of the link, or those of the visited address', function () {
    redirectLink(['utm_source' => 'newsletter', 'utm_medium' => 'email']);

    $this->get('/spring?utm_source=poster&utm_term[]=x');

    Queue::assertPushed(RecordLinkClickJob::class, fn ($job) => $job->utmParams === ['utm_source' => 'poster', 'utm_medium' => 'email']);
});

test('an expired link stays in its owner\'s list and does not open', function () {
    $link = redirectLink(['title' => 'Old sale', 'expires_at' => now()->subDay()]);
    $this->artisan('schedule:list')->doesntExpectOutputToContain('links:expire');

    $this->get('/spring')->assertStatus(410);
    $this->actingAs($this->user)->get('/app/links')->assertSee('Old sale')->assertSee('Expired');
    $this->get('/app/links?status=active')->assertDontSee('Old sale');
    $this->get('/app/links?status=inactive')->assertSee('Old sale');
    expect($link->refresh()->trashed())->toBeFalse();
});

test('links that the old job deleted come back, and links their owner deleted do not', function () {
    $deleted = fn (string $code, string $at, array $data = []) => tap(redirectLink($data + ['short_code' => $code, 'is_active' => false, 'expires_at' => '2026-12-20 08:30:00']),
        fn (Link $link) => Link::whereKey($link->id)->toBase()->update(['deleted_at' => $at]));

    $byJob       = $deleted('job', '2026-12-20 09:00:04');
    $byOwner     = $deleted('owner', '2026-12-20 09:17:00');
    $beforeEnd   = $deleted('early', '2026-12-20 08:00:04');
    $neverExpire = $deleted('never', '2026-12-20 09:00:04', ['expires_at' => null]);

    (require database_path('migrations/2026_12_28_090000_restore_links_deleted_on_expiry.php'))->up();

    expect(Link::pluck('id')->all())->toBe([$byJob->id])
        ->and($byJob->refresh()->is_active)->toBeTrue();
    $this->get('/job')->assertStatus(410);
});
