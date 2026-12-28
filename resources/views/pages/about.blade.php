@extends('layouts.public')

@php $operator = config('site.operator'); @endphp

@section('title', 'About us')
@section('description', config('app.name') . ' is a URL shortener with click analytics, run by ' . $operator['name'] . ', an individual developer based in ' . $operator['country'] . '.')

@section('content')
<div class="shell">
    <x-public.page-header eyebrow="About" title="A link shortener that shows you what happens next"
        lead="{{ config('app.name') }} turns long addresses into short ones and shows you where the clicks come from." />

    <section class="panel grid gap-10 md:grid-cols-2">
        <div>
            <h2 class="h-section">What it is for</h2>
            <p class="mt-4 max-w-xl leading-relaxed">Long links are hard to read out, print or remember. A short link on your own domain is easier to share, and its analytics tell you whether anyone opened it. You can work alone or share a workspace with a team.</p>
            <a href="{{ route('features') }}" class="link mt-5 inline-block">See the features</a>
        </div>
        <div>
            <h2 class="h-section">Who runs it</h2>
            <p class="mt-4 max-w-xl leading-relaxed">{{ config('app.name') }} is run by {{ $operator['name'] }}, an individual software developer based in {{ $operator['country'] }}.</p>
            <a href="{{ $operator['url'] }}" class="link mt-5 inline-block">Visit {{ parse_url($operator['url'], PHP_URL_HOST) }}</a>
        </div>
    </section>

    <section class="panel">
        <h2 class="h-section">Where we stand</h2>
        <div class="mt-7 grid gap-4 md:grid-cols-3" data-reveal-group>
            <div class="glass p-6">
                <h3 class="h-card">Your data</h3>
                <p class="mt-2 text-sm leading-relaxed">We do not sell personal data or use it for advertising. The <a class="link" href="{{ route('privacy') }}">privacy policy</a> lists what we record and who receives it.</p>
            </div>
            <div class="glass p-6">
                <h3 class="h-card">Harmful links</h3>
                <p class="mt-2 text-sm leading-relaxed">Phishing, malware and spam are not allowed. If you come across such a link, <a class="link" href="{{ route('contact', ['topic' => 'abuse']) }}">report it</a>.</p>
            </div>
            <div class="glass p-6">
                <h3 class="h-card">Payments</h3>
                <p class="mt-2 text-sm leading-relaxed">{{ \App\Support\PublicPlans::PAYMENT_NOTE }}</p>
            </div>
        </div>
    </section>
</div>
@endsection
