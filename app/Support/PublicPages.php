<?php

namespace App\Support;

/**
 * The site's own pages that search engines should list. The sitemap, llms.txt and the
 * canonical addresses are built from this list, so a new public page only has to be added here.
 */
class PublicPages
{
    /** Route name => [name of the page, what a visitor finds there] */
    public const PAGES = [
        'home'                 => ['Home', 'What the service does, how it works, plans and common questions.'],
        'features'             => ['Features', 'Every feature, grouped by links, analytics, sharing and teams.'],
        'pricing'              => ['Pricing', 'Plans, monthly prices and limits.'],
        'help'                 => ['Help', 'Guides to short links, custom domains, analytics, QR codes, teams and accounts.'],
        'guides'               => ['Guides', 'Practical guides, each about one job.'],
        'guides.custom-domain' => ['Use your own domain for short links', 'Pick the address, add two DNS records, and fix a verification that fails.'],
        'guides.track-clicks'  => ['Track clicks on a link', 'What to count, what the numbers mean, and why other tools show fewer visits.'],
        'guides.qr-code'       => ['Make a QR code you can change later', 'Change where a printed code leads, count the scans, and print it so that it works.'],
        'guides.link-previews' => ['Change the preview a link shows', 'Choose the title and picture that WhatsApp, Facebook, X and LinkedIn show.'],
        'about'                => ['About', 'What the service is for and who runs it.'],
        'contact'              => ['Contact', 'How to reach us and how to report a harmful link.'],
        'privacy'              => ['Privacy Policy', 'What is recorded about account holders and link visitors.'],
        'terms'                => ['Terms of Service', 'The rules for using the service.'],
    ];

    /**
     * Address of a page on the main domain. Customers' own domains show the same pages,
     * so an address built from the current request would make each of them a duplicate.
     */
    public static function url(string $route): string
    {
        return rtrim(config('app.url'), '/') . route($route, absolute: false);
    }

    /** @return array<string, array{string, string}> the guides, without the page that lists them */
    public static function guides(): array
    {
        return array_filter(self::PAGES, fn (string $route) => str_starts_with($route, 'guides.'), ARRAY_FILTER_USE_KEY);
    }

    /**
     * The path from the home page to the page being shown. Empty on the home page and on
     * pages that are not in the list.
     *
     * @return list<array{string, string}> name and address
     */
    public static function breadcrumbs(): array
    {
        $route = request()->route()?->getName();

        if ($route === 'home' || ! isset(self::PAGES[$route])) {
            return [];
        }

        $path = ['home', ...(str_starts_with($route, 'guides.') ? ['guides'] : []), $route];

        return array_map(fn (string $step) => [self::PAGES[$step][0], self::url($step)], $path);
    }

    /** The name of the page being shown, or null when it is not one of the public pages. */
    public static function currentName(): ?string
    {
        return self::PAGES[request()->route()?->getName()][0] ?? null;
    }

    /** The canonical address of the page being shown, or null when it is not one of the public pages. */
    public static function currentUrl(): ?string
    {
        return self::currentName() ? self::url(request()->route()->getName()) : null;
    }
}
