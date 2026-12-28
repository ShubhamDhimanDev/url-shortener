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
        // Not a Blade view: where PHP has short_open_tag on, "<?xml" in a view is read as PHP code.
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach (array_keys(PublicPages::PAGES) as $route) {
            $xml .= '    <url><loc>' . e(PublicPages::url($route)) . "</loc></url>\n";
        }

        return response($xml . "</urlset>\n")->header('Content-Type', 'application/xml; charset=utf-8');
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
