{{-- Tells search engines and AI assistants what the product is, who runs it and what the plans cost. --}}
@props(['plans'])

@php
    use App\Support\PublicPages;

    $home     = PublicPages::url('home');
    $operator = config('site.operator');
@endphp

<x-seo.json-ld :data="['@graph' => [
    [
        '@type'     => 'WebSite',
        '@id'       => $home . '#website',
        'name'      => config('app.name'),
        'url'       => $home,
        'publisher' => ['@id' => $operator['id']],
    ],
    [
        '@type'  => 'Person',
        '@id'    => $operator['id'],
        'name'   => $operator['name'],
        'url'    => $operator['url'],
        'sameAs' => $operator['profiles'],
    ],
    [
        '@type'               => 'WebApplication',
        '@id'                 => $home . '#app',
        'name'                => config('app.name'),
        'url'                 => $home,
        'image'               => $home . 'logo-512.png',
        'description'         => 'A URL shortener with click analytics, custom slugs, custom domains, QR codes, link previews and team workspaces.',
        'applicationCategory' => 'UtilitiesApplication',
        'operatingSystem'     => 'Any, in a web browser',
        'publisher'           => ['@id' => $operator['id']],
        'offers'              => $plans->map(fn ($plan) => [
            '@type'         => 'Offer',
            'name'          => $plan['name'],
            'description'   => implode(', ', $plan['features']),
            'url'           => PublicPages::url('pricing'),
            'price'         => $plan['amount'],
            'priceCurrency' => $plan['currency'],
            'priceSpecification' => [
                '@type'         => 'UnitPriceSpecification',
                'price'         => $plan['amount'],
                'priceCurrency' => $plan['currency'],
                'unitCode'      => 'MON',
            ],
        ])->all(),
    ],
]]" />
