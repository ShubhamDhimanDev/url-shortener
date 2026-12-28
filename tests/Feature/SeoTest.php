<?php

use App\Support\PublicPages;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    config(['app.url' => 'https://short.test']);
});

/** The structured data blocks of a page, decoded. */
function structuredData(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $blocks);

    return array_map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $blocks[1]);
}

test('each public page has one title, description, canonical address and preview', function (string $route) {
    // Opened through a customer's own domain, the canonical address is still on the main one.
    $html = $this->get('https://go.customer.test' . route($route, absolute: false))->assertOk()->getContent();

    foreach (['<title>', '<meta name="description"', '<link rel="canonical"', '<meta property="og:title"', '<meta property="og:image"', '<h1'] as $tag) {
        expect(substr_count($html, $tag))->toBe(1, "{$tag} on {$route}");
    }
    expect($html)
        ->toContain('<link rel="canonical" href="' . PublicPages::url($route) . '" />')
        ->toContain('content="https://short.test/og-image.png"')
        ->not->toContain('noindex')
        ->not->toContain('&amp;amp;')
        ->not->toContain('&amp;#039;');
    structuredData($html);
})->with(array_keys(PublicPages::PAGES));

test('titles and descriptions differ between pages and are not cut off in results', function () {
    $pages = collect(PublicPages::PAGES)->keys()->map(function ($route) {
        $html = $this->get(route($route))->getContent();
        preg_match('#<title>(.*?)</title>#', $html, $title);
        preg_match('#<meta name="description" content="(.*?)"#', $html, $description);

        return ['title' => html_entity_decode($title[1]), 'description' => html_entity_decode($description[1])];
    });

    expect($pages->pluck('title')->unique())->toHaveCount($pages->count());
    expect($pages->pluck('description')->unique())->toHaveCount($pages->count());
    expect($pages->max(fn ($page) => mb_strlen($page['description'])))->toBeLessThanOrEqual(165);
});

test('the structured data matches the plans and the questions on the page', function () {
    $html = $this->get(route('home'))->getContent();
    [$product, $faq] = structuredData($html);

    $app = collect($product['@graph'])->firstWhere('@type', 'WebApplication');
    expect(array_column($app['offers'], 'price', 'name'))->toEqual(['Free' => 0, 'Pro' => 499, 'Business' => 1499]);
    expect($app['image'])->toBe('https://short.test/logo-512.png')->and(public_path('logo-512.png'))->toBeFile();
    expect($app)->not->toHaveKeys(['aggregateRating', 'review']);

    foreach ($faq['mainEntity'] as $question) {
        expect(html_entity_decode($html))->toContain($question['name'])->toContain($question['acceptedAnswer']['text']);
    }
});

test('sign-in helper pages are kept out of search results', function () {
    $this->get(route('password.request'))->assertSee('<meta name="robots" content="noindex" />', false);
    $this->get(route('login'))->assertDontSee('noindex')->assertSee('<link rel="canonical" href="https://short.test/login" />', false);
});

test('the sitemap lists the public pages on the main domain', function () {
    $response = $this->get('https://go.customer.test/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8');

    $urls = array_map(fn ($url) => (string) $url->loc, iterator_to_array(simplexml_load_string($response->getContent())->url, false));
    expect($urls)->toBe(array_map(PublicPages::url(...), array_keys(PublicPages::PAGES)));
});

test('robots.txt keeps crawlers out of the app but not off short links', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee("Disallow: /app/\n", false)
        ->assertSee('Sitemap: https://short.test/sitemap.xml')
        ->assertDontSee("Disallow: /\n", false);
});

test('a guide says where it sits on the site', function () {
    $blocks = structuredData($this->get(route('guides.qr-code'))->getContent());

    $path = collect($blocks)->firstWhere('@type', 'BreadcrumbList')['itemListElement'];
    expect(array_column($path, 'item'))->toBe(['https://short.test/', 'https://short.test/guides', 'https://short.test/guides/qr-code-for-a-link']);
    expect(array_column($blocks, '@type'))->toContain('TechArticle', 'FAQPage');
});

test('llms.txt shows the current plans', function () {
    $this->get('/llms.txt')
        ->assertOk()
        ->assertSee('Free, ₹0 per month: 20 new links per month', false)
        ->assertSee('[Pricing](https://short.test/pricing)', false);
});

test('the home page carries the Google Search Console tag', function () {
    $this->get('/')->assertSee('<meta name="google-site-verification" content="y3Zj_9NrQavGTwbN8xB4asu9MtIrTJ5WyVuScP3xfNU" />', false);
});
