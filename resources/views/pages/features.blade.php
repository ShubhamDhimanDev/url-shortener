@extends('layouts.public')

@section('title', 'Link shortener features: analytics, custom domains, QR codes')
@section('description', 'Custom slugs, click analytics with bot filtering, your own domain, QR codes, link passwords, expiry dates, UTM tags and team workspaces.')

@php
    $groups = [
        [
            'eyebrow'  => 'Links',
            'title'    => 'Decide how each link looks and behaves',
            'features' => [
                ['edit', 'tone-violet', 'Your own slug', 'Pick a readable ending with letters, numbers, hyphens and underscores, or let us generate a six-character one.'],
                ['lock', 'tone-blue', 'Password', 'Visitors have to enter the password before they are sent on.'],
                ['event_busy', 'tone-amber', 'Expiry date', 'Choose the date and time after which a link stops working.'],
                ['pause_circle', 'tone-teal', 'Pause and resume', 'Switch a link off and on again without deleting it.'],
            ],
        ],
        [
            'eyebrow'  => 'Analytics',
            'title'    => 'See who opens your links',
            'features' => [
                ['bar_chart', 'tone-violet', 'Total and unique clicks', 'Follow clicks day by day for any date range. New clicks can take around ten minutes to show.'],
                ['public', 'tone-teal', 'Countries and referrers', 'See which countries your visitors are in and which sites sent them.'],
                ['devices', 'tone-blue', 'Devices and browsers', 'Compare desktop, mobile and tablet, and see the browsers and operating systems people use.'],
                ['smart_toy', 'tone-amber', 'Bot filtering', 'Clicks from bots we recognise are left out of your numbers.'],
            ],
        ],
        [
            'eyebrow'  => 'Sharing',
            'title'    => 'Use your links anywhere',
            'features' => [
                ['language', 'tone-blue', 'Custom domains', 'Share links from a domain you own. Once you verify it, we request an SSL certificate from Let\'s Encrypt.'],
                ['qr_code_2', 'tone-violet', 'QR codes', 'Make a QR code for a link, choose its colours and size, and download it.'],
                ['sell', 'tone-teal', 'UTM tags', 'Save UTM values on a link and they are added to the destination address, ready for your own analytics tool.'],
                ['ads_click', 'tone-amber', 'Meta Pixel and Google tag', 'Add your ID to a link and the script loads just before the visitor is sent on.'],
            ],
        ],
        [
            'eyebrow'  => 'Previews and safety',
            'title'    => 'Look right when shared, and stay safe to open',
            'features' => [
                ['send', 'tone-violet', 'Link previews', 'Choose the title, description and image that WhatsApp, Facebook, X and LinkedIn show for your link.'],
                ['search', 'tone-blue', 'Page for search and AI', 'Publish an optional page about a link, with a summary, questions and answers that search engines and AI assistants can read.'],
                ['shield', 'tone-teal', 'Harmful links blocked', 'We check each destination against a list of websites known for phishing, malware and scams, and block links that lead to them.'],
                ['security', 'tone-amber', 'Password guesses limited', 'After five wrong passwords for a link, a visitor has to wait 15 minutes.'],
            ],
        ],
    ];
@endphp

@section('content')
<div class="shell">
    <x-public.page-header eyebrow="Features" title="Everything your short links can do"
        lead="Create the link, share it from your own domain, and see where the clicks come from.">
        <a href="{{ route('register') }}" class="btn btn-dark">Create a free account <x-ui.icon name="arrow_outward" /></a>
        <a href="{{ route('pricing') }}" class="btn btn-light">Compare plans</a>
        <a href="{{ route('guides') }}" class="btn btn-light">Read the guides</a>
    </x-public.page-header>

    @foreach ($groups as $group)
        <section class="panel">
            <p class="eyebrow">{{ $group['eyebrow'] }}</p>
            <h2 class="h-section mt-2">{{ $group['title'] }}</h2>
            <div class="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-reveal-group>
                @foreach ($group['features'] as [$icon, $tone, $name, $text])
                    <div class="glass p-5">
                        <span class="icon-tile {{ $tone }}"><x-ui.icon :name="$icon" /></span>
                        <h3 class="h-card mt-5">{{ $name }}</h3>
                        <p class="mt-2 text-sm leading-relaxed">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    <section class="panel grid items-center gap-8 lg:grid-cols-2">
        <div>
            <p class="eyebrow">Teams</p>
            <h2 class="h-section mt-2">Share the work with your team</h2>
            <p class="mt-4 max-w-xl leading-relaxed">Create a team and its links, domains and analytics live in one shared workspace. Add people who already have an account as an admin or a member, and switch between your own links and the team's at any time.</p>
        </div>
        <div class="glass p-6">
            <h3 class="h-card">Some features depend on your plan</h3>
            <p class="mt-2 text-sm leading-relaxed">Custom domains, QR codes, link passwords, expiry dates, Meta Pixel and Google tag are part of the paid plans.</p>
            <a href="{{ route('pricing') }}" class="link mt-4 inline-block text-sm">See what each plan includes</a>
        </div>
    </section>
</div>
@endsection
