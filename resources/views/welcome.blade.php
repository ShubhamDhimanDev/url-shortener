@extends('layouts.public')

@section('title', 'URL shortener with click analytics')
@section('description', 'Shorten URLs for free, choose your own slug and see where the clicks come from. Paid plans add your own domain, QR codes, passwords and expiry dates.')

@push('head')
    <meta name="google-site-verification" content="{{ config('site.google_site_verification') }}" />
    <x-seo.app :plans="$plans" />
@endpush

@php
    $host = parse_url(config('app.url'), PHP_URL_HOST);
    $featuresUrl = Route::has('features') ? route('features') : null;

    $features = [
        ['bar_chart', 'tone-amber', 'Click analytics', 'Total and unique clicks, countries, devices, browsers and referrers, for any date range.'],
        ['edit', 'tone-violet', 'Your own slug', 'Pick a readable ending, or let us generate a six-character one.'],
        ['language', 'tone-blue', 'Custom domains', 'Share links from a domain you own. We request the SSL certificate for you.'],
        ['qr_code_2', 'tone-teal', 'QR codes', 'Make a QR code for any link, in your own colours.'],
    ];

    $linkOptions = [
        ['lock', 'Password', 'Asked before the redirect'],
        ['event_busy', 'Expiry date', 'The link stops that day'],
        ['sell', 'UTM tags', 'Added to the address'],
        ['smart_toy', 'Bot filtering', 'Known bots not counted'],
        ['ads_click', 'Meta Pixel', 'Loads before the redirect'],
        ['code', 'Google tag', 'Loads before the redirect'],
    ];

    $steps = [
        ['person_add', 'Create an account', 'Sign up with your name and email address, and confirm the address.'],
        ['add_link', 'Shorten a link', 'Paste the long URL, and pick a slug if you want one.'],
        ['insights', 'See the clicks', 'Share it, then open the link’s analytics page.'],
    ];

    $freePlan = $plans->firstWhere('is_free', true);

    $faqs = [
        ['q' => 'What is a URL shortener?', 'a' => 'A URL shortener turns a long web address into a short link that redirects to it. A short link is easier to share, print and read out, and the shortener can count how often it is opened.'],
        ['q' => 'Is there a free plan?', 'a' => $freePlan
            ? 'Yes. The ' . $freePlan['name'] . ' plan includes ' . lcfirst($freePlan['features'][0]) . ', your own slugs and click analytics. You do not need a card.'
            : 'Yes. You can create an account and shorten links without giving a card.'],
        ['q' => 'Can I use my own domain?', 'a' => 'Yes, custom domains come with the paid plans. Add the domain, create the DNS records we show you, and verify it. We then request an SSL certificate from Let’s Encrypt.', 'link' => ['See how to connect a domain', route('help') . '#domains']],
        ['q' => 'Can I change where a short link leads?', 'a' => 'Yes. Edit the link and enter a new destination. The short link itself stays the same, so printed links and QR codes keep working.'],
        ['q' => 'Can I choose the picture a link shows when I share it?', 'a' => 'Yes. Set a title, description and image on the link, and apps such as WhatsApp, Facebook, X and LinkedIn show them.', 'link' => ['See how to change a preview', route('guides.link-previews')]],
        ['q' => 'What do you record when someone clicks?', 'a' => 'The time, IP address, approximate location, device, browser, operating system and referring page.', 'link' => ['The privacy policy has the details', route('privacy')]],
        ['q' => 'Are bots counted?', 'a' => 'Clicks from bots we recognise are left out of your numbers. No bot filter catches everything.'],
        ['q' => 'How do teams work?', 'a' => 'Sign up first, then upgrade to a team from your account. You can bring your links along, and invite people by email.'],
        ['q' => 'Is there an API?', 'a' => 'Not at the moment.'],
    ];
@endphp

@section('content')
<div class="shell">

    {{-- ── Hero ── --}}
    <section class="panel grid grid-cols-[minmax(0,1fr)] items-center gap-8 lg:grid-cols-[1.05fr_1fr] lg:py-6">
        <div>
            <p class="eyebrow">URL shortener</p>
            <h1 class="h-display mt-3">Short links <span class="text-gradient block pb-1">you can measure.</span></h1>
            <p class="mt-4 max-w-[30rem] text-lg leading-relaxed">Turn long URLs into short ones, see where the clicks come from, and share them from your own domain, on your own or with a team.</p>

            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="btn btn-dark">Create a free account <x-ui.icon name="arrow_outward" /></a>
                <a href="{{ $featuresUrl ?? '#features' }}" class="btn btn-light">See the features</a>
            </div>
            <p class="mt-3 text-sm text-muted">No card needed</p>

            <div class="mt-9 max-w-[30rem]">
                <p class="text-sm text-muted">Before and after</p>
                <p class="mt-1.5 truncate text-muted line-through decoration-accent-soft/70">https://shop.example.com/collections/spring?ref=newsletter&amp;id=48213</p>
                <p class="mt-1 text-lg font-semibold text-ink">{{ $host }}<span class="text-accent">/spring</span></p>
            </div>
        </div>

        <div class="relative mx-auto aspect-square w-full max-w-[32rem]">
            <div class="hero-frame"></div>
            <img src="{{ Vite::asset('resources/images/chain.webp') }}" alt="" width="900" height="900" fetchpriority="high" class="drift absolute inset-0 size-full scale-110 drop-shadow-[0_30px_30px_rgb(84_66_170/0.35)]" />

            <div class="glass-float drift-slow absolute top-[7%] right-0 w-29 p-3 text-center sm:w-34 sm:p-3.5">
                <img src="{{ Vite::asset('resources/images/qr.svg') }}" alt="QR code that opens {{ $host }}" width="200" height="200" class="w-full rounded-md bg-white p-1.5" />
                <p class="mt-2 text-xs text-ink">Opens this site</p>
            </div>

            <div class="glass-float absolute right-0 bottom-[7%] w-40 p-3.5 sm:w-48 sm:p-4">
                <p class="text-xs">Clicks this week</p>
                <p class="text-xl font-semibold text-ink">248</p>
                <svg viewBox="0 0 160 44" class="mt-1 w-full overflow-visible" fill="none" aria-hidden="true">
                    <path d="M2 40C16 38 20 29 34 31s16 7 30 3 14-14 28-12 16 7 30 1 18-14 34-20" stroke="url(#line)" stroke-width="2.5" stroke-linecap="round" />
                    <circle cx="156" cy="3" r="3.5" fill="#6f93f5" />
                    <defs><linearGradient id="line"><stop stop-color="#a779f7" /><stop offset="1" stop-color="#6f93f5" /></linearGradient></defs>
                </svg>
                <p class="mt-2 text-xs text-muted">Example data</p>
            </div>

            <div class="glass-float drift absolute bottom-[24%] left-0 grid size-16 place-items-center rounded-full text-accent sm:size-19">
                <x-ui.icon name="link" class="text-3xl!" />
            </div>
        </div>
    </section>

    {{-- ── Who it is for ── --}}
    <section class="panel grid gap-8 lg:grid-cols-2 lg:gap-16">
        <div>
            <p class="eyebrow">What it does</p>
            <h2 class="h-section mt-2">One place for the links you share</h2>
            <ul class="glass mt-6 grid gap-5 p-5 sm:grid-cols-3" data-reveal>
                @foreach ([['person', 'Solo', 'Your own workspace'], ['groups', 'Team', 'Shared links and roles'], ['language', 'Branded', 'Links on your domain']] as [$icon, $name, $text])
                    <li>
                        <x-ui.icon :name="$icon" class="text-accent" />
                        <p class="h-card mt-1">{{ $name }}</p>
                        <p class="text-sm text-muted">{{ $text }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="self-center">
            <p class="max-w-[32rem] text-lg leading-relaxed">Keep a team’s links in one place and give people the admin or member role, or work alone in your own space. Every link has <strong class="font-medium text-ink">its own analytics page.</strong></p>
            <a href="{{ route('register') }}" class="btn btn-light mt-6">Create a free account <x-ui.icon name="arrow_outward" /></a>
        </div>
    </section>

    {{-- ── Features ── --}}
    <section id="features" class="panel">
        <img src="{{ Vite::asset('resources/images/orb.webp') }}" alt="" width="400" height="400" loading="lazy" class="drift pointer-events-none absolute top-0 -right-14 hidden size-44 xl:block" />

        <p class="eyebrow">Features</p>
        <h2 class="h-section mt-2">Know what happens after you share</h2>

        <div class="relative mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-4" data-reveal-group>
            @foreach ($features as [$icon, $tone, $name, $text])
                <a href="{{ $featuresUrl ?? route('register') }}" class="glass glass-link flex flex-col p-5">
                    <span class="icon-tile {{ $tone }}"><x-ui.icon :name="$icon" /></span>
                    <h3 class="h-card mt-5">{{ $name }}</h3>
                    <p class="mt-1.5 text-[0.9375rem] leading-relaxed">{{ $text }}</p>
                    <x-ui.icon name="arrow_outward" class="mt-auto self-end pt-3 text-xl! text-ink" />
                </a>
            @endforeach
        </div>
    </section>

    {{-- ── Options on a link ── --}}
    <section class="panel">
        <p class="eyebrow">Link options</p>
        <h2 class="h-section mt-2">Set on each link, only when you need it</h2>
        <p class="mt-2">Some of these come with a paid plan.</p>

        <ul class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6 lg:gap-4" data-reveal-group>
            @foreach ($linkOptions as [$icon, $name, $text])
                <li class="glass px-3 py-5 text-center">
                    <x-ui.icon :name="$icon" class="text-3xl! text-accent" />
                    <p class="h-card mt-2">{{ $name }}</p>
                    <p class="mt-0.5 text-[0.8125rem] text-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- ── A look inside ── --}}
    <section class="panel">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">A look inside</p>
                <h2 class="h-section mt-2">What you work with</h2>
            </div>
            <p class="text-sm text-muted">Illustrations with example data</p>
        </div>

        <div class="mt-7 grid gap-5 lg:grid-cols-3" data-reveal-group>
            <figure class="glass overflow-hidden">
                <div class="grid h-56 content-end bg-linear-to-br from-[#eae3fd] to-[#cfc0fa] px-6 pt-6" aria-hidden="true">
                    <div class="rounded-t-xl bg-white/85 p-4 pb-0 shadow-float">
                        <p class="text-xs text-muted">Clicks per day</p>
                        <div class="mt-3 flex h-28 items-end gap-1.5">
                            @foreach ([34, 48, 40, 62, 55, 78, 70, 92, 74, 88, 66, 97] as $bar)
                                <span class="flex-1 rounded-t bg-linear-to-t from-[#8f9ff5] to-[#a779f7]" style="height: {{ $bar }}%"></span>
                            @endforeach
                        </div>
                    </div>
                </div>
                <figcaption class="p-5"><span class="h-card block">Analytics for each link</span><span class="text-sm text-muted">Clicks over time, for the dates you pick</span></figcaption>
            </figure>

            <figure class="glass overflow-hidden">
                <div class="grid h-56 content-end bg-linear-to-br from-[#e2e9ff] to-[#b9c8fb] px-4 pt-6 sm:px-6" aria-hidden="true">
                    <div class="rounded-t-xl bg-white/85 px-3 pt-2 sm:px-4 shadow-float">
                        @foreach ([['spring', '248', 'badge-success', 'Active'], ['menu', '131', 'badge-success', 'Active'], ['webinar', '86', '', 'Expired']] as [$slug, $clicks, $tone, $status])
                            <div class="flex items-center gap-2 border-b border-line/60 py-3 sm:gap-3 text-sm last:border-0">
                                <x-ui.icon name="link" class="text-lg! text-accent" />
                                <span class="font-medium text-ink">/{{ $slug }}</span>
                                <span class="ml-auto tabular-nums">{{ $clicks }}</span>
                                <span class="badge {{ $tone }} w-16 justify-center">{{ $status }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <figcaption class="p-5"><span class="h-card block">All your links</span><span class="text-sm text-muted">With clicks and status side by side</span></figcaption>
            </figure>

            <figure class="glass overflow-hidden">
                <div class="grid h-56 place-items-center bg-linear-to-br from-[#e0f3f4] to-[#aedfe3]" aria-hidden="true">
                    <div class="flex items-center gap-5">
                        <img src="{{ Vite::asset('resources/images/qr.svg') }}" alt="" width="200" height="200" loading="lazy" class="size-34 rounded-xl bg-white p-3 shadow-float" />
                        <div class="grid gap-2.5">
                            @foreach (['#11111f', '#5b2cc4', '#0c6266'] as $colour)
                                <span class="size-8 rounded-full border-3 border-white shadow-pill" style="background: {{ $colour }}"></span>
                            @endforeach
                        </div>
                    </div>
                </div>
                <figcaption class="p-5"><span class="h-card block">QR codes</span><span class="text-sm text-muted">Choose the colours, then download</span></figcaption>
            </figure>
        </div>
    </section>

    {{-- ── How it works ── --}}
    <section id="how-it-works" class="panel">
        <p class="eyebrow">How it works</p>
        <h2 class="h-section mt-2">From long URL to first click</h2>

        <ol class="mt-7 grid gap-5 md:grid-cols-3 md:gap-9" data-reveal-group>
            @foreach ($steps as [$icon, $name, $text])
                <li class="glass flex gap-4 p-5">
                    <span class="icon-tile"><x-ui.icon :name="$icon" /></span>
                    <div>
                        <p class="text-lg text-muted" aria-hidden="true">0{{ $loop->iteration }}</p>
                        <h3 class="h-card">{{ $name }}</h3>
                        <p class="mt-1 text-[0.9375rem] leading-relaxed">{{ $text }}</p>
                    </div>
                    @unless ($loop->last)
                        <x-ui.icon name="arrow_forward" class="absolute top-1/2 -right-7.5 hidden! -translate-y-1/2 text-xl! text-accent-soft md:block!" />
                    @endunless
                </li>
            @endforeach
        </ol>
    </section>

    {{-- ── Pricing ── --}}
    @if ($plans->isNotEmpty())
        <section id="pricing" class="panel">
            <p class="eyebrow">Pricing</p>
            <h2 class="h-section mt-2">Start free, move up when you need more</h2>

            <div class="mt-7 grid gap-5 md:grid-cols-[repeat(auto-fit,minmax(17rem,1fr))]" data-reveal-group>
                @foreach ($plans as $plan)
                    <article class="glass flex flex-col p-6">
                        <h3 class="h-card">{{ $plan['name'] }}</h3>
                        <p class="mt-1 text-[0.9375rem]">{{ $plan['description'] }}</p>
                        <p class="mt-5"><span class="text-4xl font-semibold tracking-tight text-ink">{{ $plan['price'] }}</span> <span class="text-sm text-muted">per month</span></p>
                        <p class="mt-1 min-h-5 text-sm text-accent">{{ ! $plan['is_free'] && $plan['trial_days'] ? $plan['trial_days'] . '-day trial' : '' }}</p>
                        <ul class="mt-4 mb-7 grid gap-2.5 text-[0.9375rem]">
                            @foreach ($plan['features'] as $feature)
                                <li class="flex gap-2.5"><x-ui.icon name="check" class="text-xl! leading-snug! text-accent" />{{ $feature }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ route('register') }}" class="btn {{ $plan['is_free'] ? 'btn-dark' : 'btn-light' }} mt-auto" aria-label="Create a free account, {{ $plan['name'] }} plan">Create a free account</a>
                    </article>
                @endforeach
            </div>
            <p class="mt-5 text-sm text-muted">{{ \App\Support\PublicPlans::PAYMENT_NOTE }}</p>
        </section>
    @endif

    {{-- ── Questions ── --}}
    <section id="faq" class="panel grid gap-7 lg:grid-cols-[1fr_1.7fr]">
        <div>
            <p class="eyebrow">Questions</p>
            <h2 class="h-section mt-2">Before you sign up</h2>
            @if (Route::has('help'))
                <a href="{{ route('help') }}" class="btn btn-light mt-6">Read the help page <x-ui.icon name="arrow_outward" /></a>
            @endif
        </div>
        <x-public.faq :items="$faqs" />
    </section>

    {{-- ── Closing ── --}}
    <section class="panel lg:py-20">
        <img src="{{ Vite::asset('resources/images/swirl.webp') }}" alt="" width="700" height="700" loading="lazy" class="pointer-events-none absolute right-0 bottom-0 hidden size-80 sm:block md:right-0 md:bottom-0 lg:size-96" />
        <div class="relative max-w-[30rem]">
            <p class="eyebrow">Get started</p>
            <h2 class="h-page mt-2">Shorten your first link</h2>
            <p class="mt-3 text-lg">Create an account, paste a URL and share it.</p>
            <a href="{{ route('register') }}" class="btn btn-dark mt-6">Create a free account <x-ui.icon name="arrow_outward" /></a>
        </div>
    </section>
</div>
@endsection
