<?php

namespace App\Http\Controllers;

use App\Support\PublicPages;
use App\Support\PublicPlans;
use Illuminate\Http\Response;

/** Files that search engines and AI assistants read. None of them lists customers' short links. */
class SeoController extends Controller
{
    public function robots(): Response
    {
        // Short links stay open to crawlers, or social networks could not follow them.
        return $this->text(implode("\n", [
            'User-agent: *',
            'Disallow: /app$',
            'Disallow: /app/',
            'Disallow: /super-admin$',
            'Disallow: /super-admin/',
            '',
            'Sitemap: ' . PublicPages::url('sitemap'),
            '',
        ]));
    }

    public function sitemap(): Response
    {
        $urls = array_map(PublicPages::url(...), array_keys(PublicPages::PAGES));

        return response()->view('seo.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function llms(): Response
    {
        return $this->text(view('seo.llms', ['plans' => PublicPlans::all()])->render());
    }

    private function text(string $content): Response
    {
        return response($content)->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
