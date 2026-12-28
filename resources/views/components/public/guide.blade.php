{{--
    A guide: text, questions and the other guides. Set the "title" and "description" sections in the page.
    $questions is the list that <x-public.faq> takes.
--}}
@props(['title', 'lead', 'updated', 'questions' => []])

@php
    $date   = \Illuminate\Support\Carbon::parse($updated);
    $home   = \App\Support\PublicPages::url('home');
    $author = ['@type' => 'Organization', 'name' => config('app.name'), 'url' => $home, 'logo' => $home . 'logo-512.png'];
@endphp

@push('head')
    <x-seo.json-ld :data="[
        '@type'            => 'TechArticle',
        'headline'         => $title,
        'description'      => $lead,
        'dateModified'     => $date->toDateString(),
        'mainEntityOfPage' => \App\Support\PublicPages::currentUrl(),
        'author'           => $author,
        'publisher'        => $author,
    ]" />
@endpush

<div class="shell">
    <x-public.page-header eyebrow="Guide" :title="$title" :lead="$lead" />

    <div class="panel grid gap-10 lg:grid-cols-[1fr_17rem] lg:gap-16">
        <article class="prose-glass min-w-0">
            <p class="text-sm text-muted">Updated <time datetime="{{ $date->toDateString() }}">{{ $date->format('j F Y') }}</time></p>
            {{ $slot }}
        </article>

        <aside>
            <nav class="lg:sticky lg:top-28" aria-labelledby="guides-heading">
                <h2 id="guides-heading" class="text-sm font-semibold">More guides</h2>
                <ul class="mt-2 text-sm">
                    @foreach (\App\Support\PublicPages::guides() as $route => [$name])
                        @unless (request()->routeIs($route))
                            <li><a href="{{ route($route) }}" class="inline-block py-1 pointer-coarse:py-2 hover:text-accent">{{ $name }}</a></li>
                        @endunless
                    @endforeach
                </ul>
                <a href="{{ route('register') }}" class="btn btn-dark mt-6">Create a free account</a>
            </nav>
        </aside>
    </div>

    @if ($questions)
        <section class="panel grid gap-7 lg:grid-cols-[1fr_1.7fr]">
            <h2 class="h-section">Common questions</h2>
            <x-public.faq :items="$questions" />
        </section>
    @endif
</div>
