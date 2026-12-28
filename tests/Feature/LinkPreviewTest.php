<?php

use App\Jobs\RecordLinkClickJob;
use App\Models\Link;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

const WHATSAPP  = 'WhatsApp/2.23.20.0 A';
const GOOGLEBOT = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';
const BROWSER   = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 [FBAN/FBIOS;FBAV/480.0]';

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    Storage::fake('public');
    Queue::fake([RecordLinkClickJob::class]);

    $this->user = User::factory()->create(['ulid' => (string) Str::ulid(), 'is_active' => true]);
    $this->user->assignRole('individual');
    $this->actingAs($this->user);

    $this->link = Link::create([
        'user_id' => $this->user->id, 'short_code' => 'spring', 'destination_url' => 'https://example.com/sale',
        'title' => 'Private label',
    ]);
    $this->save = fn (array $fields) => $this->put("/app/links/{$this->link->ulid}", $fields + ['destination_url' => 'https://example.com/sale']);
    $this->open = fn (string $agent, string $path = '/spring') => $this->get($path, ['User-Agent' => $agent]);
});

test('a new link keeps its preview and public page fields', function () {
    $this->post('/app/links', [
        'destination_url' => 'https://example.com', 'short_code' => 'fresh', 'seo_title' => 'Spring sale', 'description' => 'Half price',
        'og_image_file' => UploadedFile::fake()->image('sale.png', 1200, 630), 'has_public_page' => '1', 'page_summary' => 'A sale.',
        'questions' => [['question' => '', 'answer' => ''], ['question' => 'When?', 'answer' => 'In May.']],
    ])->assertSessionHasNoErrors()->assertSessionHas('success');

    $link = Link::firstWhere('short_code', 'fresh');

    expect($link)
        ->seo_title->toBe('Spring sale')
        ->description->toBe('Half price')
        ->has_public_page->toBeTrue()
        ->page_summary->toBe('A sale.')
        ->questions->toBe([['question' => 'When?', 'answer' => 'In May.']]);
    Storage::disk('public')->assertExists($link->og_image);
    $this->get("/app/links/{$link->ulid}/edit")->assertOk()->assertSee('Remove the uploaded image');
});

test('bad preview fields are refused', function (array $fields, string $error) {
    ($this->save)($fields)->assertSessionHasErrors($error);
})->with([
    'script address'         => [['og_image' => 'javascript://example.com/%0Aalert(1)'], 'og_image'],
    'SVG upload'             => [['og_image_file' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')], 'og_image_file'],
    'public page, no title'  => [['has_public_page' => '1'], 'seo_title'],
    'question, no answer'    => [['questions' => [['question' => 'When?', 'answer' => '']]], 'questions.0.answer'],
]);

test('an uploaded image stays until it is replaced or removed, and its file goes with it', function () {
    ($this->save)(['og_image_file' => UploadedFile::fake()->image('a.jpg')]);
    $first = $this->link->refresh()->og_image;

    ($this->save)(['og_image' => '']);
    expect($this->link->refresh()->og_image)->toBe($first);

    ($this->save)(['og_image' => 'https://example.com/b.jpg', 'remove_og_image' => '1']);
    expect($this->link->refresh()->og_image)->toBe('https://example.com/b.jpg');
    Storage::disk('public')->assertMissing($first);

    ($this->save)(['og_image' => '']);
    expect($this->link->refresh()->og_image)->toBeNull();

    ($this->save)(['og_image_file' => UploadedFile::fake()->image('c.jpg')]);
    $last = $this->link->refresh()->og_image;
    $this->delete("/app/links/{$this->link->ulid}");
    Storage::disk('public')->assertMissing($last);
});

test('apps that draw previews get the chosen card, everyone else is redirected, and all are counted', function () {
    $this->link->update(['seo_title' => 'Spring "sale"', 'description' => 'Half price', 'og_image' => 'https://example.com/a.jpg']);

    ($this->open)(WHATSAPP)->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex')
        ->assertSee('<meta property="og:title" content="Spring &quot;sale&quot;">', false)
        ->assertSee('<meta property="og:description" content="Half price">', false)
        ->assertSee('<meta property="og:image" content="https://example.com/a.jpg">', false)
        ->assertDontSee('Private label');

    ($this->open)(BROWSER)->assertStatus(302)->assertRedirect('https://example.com/sale');
    ($this->open)(GOOGLEBOT)->assertStatus(302)->assertRedirect('https://example.com/sale');

    Queue::assertPushed(RecordLinkClickJob::class, 3);
});

test('without preview fields, apps follow the redirect to the real page', function () {
    ($this->open)(WHATSAPP)->assertRedirect('https://example.com/sale');
});

test('the preview of a protected link does not give away where it goes', function () {
    $this->link->update(['description' => 'Ask me', 'password' => bcrypt('secret'), 'is_password_protected' => true, 'has_public_page' => true]);

    ($this->open)(WHATSAPP)->assertOk()->assertSee('Protected link')->assertDontSee('example.com');
    $this->get('/spring/info')->assertNotFound();
});

test('the public page is the same for everyone and only exists when switched on', function () {
    $this->link->update([
        'seo_title' => 'Spring sale', 'page_summary' => 'A sale.', 'og_image' => 'https://example.com/a.jpg',
        'questions' => [['question' => 'When?', 'answer' => '</script><b>May</b>']],
    ]);
    $this->get('/spring/info')->assertNotFound();

    $this->link->update(['has_public_page' => true]);

    foreach ([BROWSER, GOOGLEBOT] as $agent) {
        $html = ($this->open)($agent, '/spring/info')->assertOk()
            ->assertSee('Spring sale')->assertSee('A sale.')->assertSee('When?')
            ->assertDontSee('Private label')->assertDontSee('</script><b>', false)->getContent();

        preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $match);
        expect(json_decode($match[1], true))
            ->{'@type'}->toBe(['WebPage', 'FAQPage'])
            ->mainEntity->{0}->acceptedAnswer->text->toBe('</script><b>May</b>');
    }

    $this->link->update(['is_active' => false]);
    $this->get('/spring/info')->assertStatus(410);
});
