{{-- Public page about one short link. Its owner switches it on and writes everything on it. --}}
@extends('layouts.public')

@section('title', $link->seo_title)
@section('description', $link->description ?: \Illuminate\Support\Str::limit($link->page_summary ?: $link->seo_title, 155))
@section('canonical', $link->public_page_url)
@if ($link->og_image_url)
    @section('image', $link->og_image_url)
    @section('image_alt', $link->seo_title)
@else
    @section('image', 'none')
@endif

@push('head')
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
@endpush

@section('content')
<div class="shell">
    <article class="mx-auto mt-5 max-w-3xl">
        <div class="glass overflow-hidden">
            @if ($link->og_image_url)
                <img src="{{ $link->og_image_url }}" alt="" class="aspect-[1.91/1] w-full object-cover">
            @endif
            <div class="p-6 sm:p-9">
                <h1 class="h-page break-words">{{ $link->seo_title }}</h1>
                @if ($link->description)
                    <p class="mt-4 text-lg break-words">{{ $link->description }}</p>
                @endif
                <div class="mt-7 flex flex-wrap items-center gap-x-5 gap-y-3">
                    {{-- Goes through the short link, so that the visit is counted. --}}
                    <a href="{{ $link->short_url }}" rel="nofollow ugc" class="btn btn-dark">Open the link <x-ui.icon name="arrow_outward" /></a>
                    <span class="min-w-0 text-sm break-all text-muted">Goes to {{ parse_url($link->destination_url, PHP_URL_HOST) }}</span>
                </div>
            </div>
        </div>

        @if ($link->page_summary)
            <section class="mt-10">
                <h2 class="h-section">In short</h2>
                <p class="mt-3 break-words whitespace-pre-line">{{ $link->page_summary }}</p>
            </section>
        @endif

        @if ($link->questions)
            <section class="mt-10">
                <h2 class="h-section">Questions and answers</h2>
                @foreach ($link->questions as $row)
                    <div class="glass mt-4 p-5 sm:p-6">
                        <h3 class="h-card break-words">{{ $row['question'] }}</h3>
                        <p class="mt-2 break-words whitespace-pre-line">{{ $row['answer'] }}</p>
                    </div>
                @endforeach
            </section>
        @endif

        <p class="mt-10 text-sm text-muted">
            This page was written by the person who made the link, not by {{ config('app.name') }}.
            <a href="{{ route('contact') }}" class="link">Report a problem</a>
        </p>
    </article>
</div>
@endsection
