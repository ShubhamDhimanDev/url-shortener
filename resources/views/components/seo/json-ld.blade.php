{{-- Structured data (schema.org). Only describe what the page itself shows. --}}
@props(['data'])

@php
    $json = json_encode(
        ['@context' => 'https://schema.org'] + $data,
        JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
    );
@endphp

<script type="application/ld+json">{!! $json !!}</script>
