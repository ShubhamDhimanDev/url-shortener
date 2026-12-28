{{--
    Title, description, canonical address, and Open Graph and Twitter tags of a page.

    url     canonical address; leave it out for pages that search engines should not list
    image   absolute URL; leave it out for the site's own preview image, or pass false for none
    robots  for example "noindex"; leave it out to allow everything
--}}
@props(['title', 'description' => null, 'url' => null, 'image' => null, 'imageAlt' => null, 'type' => 'website', 'robots' => null])

@php
    $isDefaultImage = $image === null;

    if ($isDefaultImage) {
        $image = rtrim(config('app.url'), '/') . '/og-image.png';
        $imageAlt = 'Short links you can measure: custom slugs, your own domain, QR codes and click analytics.';
    }
@endphp

<title>{{ $title }} | {{ config('app.name') }}</title>
@if ($description)
    <meta name="description" content="{{ $description }}" />
@endif
@if ($robots)
    <meta name="robots" content="{{ $robots }}" />
@endif
@if ($url)
    <link rel="canonical" href="{{ $url }}" />
    <meta property="og:url" content="{{ $url }}" />
@endif
<meta property="og:type" content="{{ $type }}" />
<meta property="og:site_name" content="{{ config('app.name') }}" />
<meta property="og:locale" content="en_US" />
<meta property="og:title" content="{{ $title }}" />
@if ($description)
    <meta property="og:description" content="{{ $description }}" />
@endif
@if ($image)
    <meta property="og:image" content="{{ $image }}" />
    @if ($isDefaultImage)
        <meta property="og:image:width" content="1200" />
        <meta property="og:image:height" content="630" />
    @endif
    @if ($imageAlt)
        <meta property="og:image:alt" content="{{ $imageAlt }}" />
    @endif
@endif
<meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}" />
