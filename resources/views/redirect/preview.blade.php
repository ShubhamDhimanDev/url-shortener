{{--
    What an app gets when it draws the preview card of a shared link. Visitors never see it.
    The link's private title must not appear here.
--}}
@php
    $title = $link->seo_title ?: ($link->is_password_protected ? 'Protected link' : parse_url($link->destination_url, PHP_URL_HOST));
    $image = $link->og_image_url;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" prefix="og: https://ogp.me/ns#">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <meta name="robots" content="noindex">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $link->short_url }}">
    <meta property="og:title" content="{{ $title }}">
    <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $title }}">
    @if ($link->description)
        <meta name="description" content="{{ $link->description }}">
        <meta property="og:description" content="{{ $link->description }}">
        <meta name="twitter:description" content="{{ $link->description }}">
    @endif
    @if ($image)
        <meta property="og:image" content="{{ $image }}">
        <meta property="og:image:alt" content="{{ $title }}">
        <meta name="twitter:image" content="{{ $image }}">
    @endif
</head>
<body>
    <h1>{{ $title }}</h1>
    @if ($link->description)<p>{{ $link->description }}</p>@endif
    <p><a href="{{ $link->short_url }}">{{ $link->short_url }}</a></p>
</body>
</html>
