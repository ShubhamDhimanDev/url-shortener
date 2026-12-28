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
        'home'     => ['Home', 'What the service does, how it works, plans and common questions.'],
        'features' => ['Features', 'Every feature, grouped by links, analytics, sharing and teams.'],
        'pricing'  => ['Pricing', 'Plans, monthly prices and limits.'],
        'help'     => ['Help', 'Guides to short links, custom domains, analytics, QR codes, teams and accounts.'],
        'about'    => ['About', 'What the service is for and who runs it.'],
        'contact'  => ['Contact', 'How to reach us and how to report a harmful link.'],
        'privacy'  => ['Privacy Policy', 'What is recorded about account holders and link visitors.'],
        'terms'    => ['Terms of Service', 'The rules for using the service.'],
    ];

    /**
     * Address of a page on the main domain. Customers' own domains show the same pages,
     * so an address built from the current request would make each of them a duplicate.
     */
    public static function url(string $route): string
    {
        return rtrim(config('app.url'), '/') . route($route, absolute: false);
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
