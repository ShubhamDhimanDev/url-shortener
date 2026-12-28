@extends('layouts.public')

@section('title', 'URL shortener pricing: free and paid plans')
@section('description', 'Compare the ' . config('app.name') . ' plans: monthly prices, link limits, custom domains and what each plan includes. The free plan needs no card.')

@push('head')
    <x-seo.app :plans="$plans" />
@endpush

@php
    $questions = [
        ['q' => 'Do I need a card to sign up?', 'a' => 'No. ' . \App\Support\PublicPlans::PAYMENT_NOTE],
        ['q' => 'What happens when I reach my monthly link limit?', 'a' => 'You cannot create more links until the next calendar month or until you change plan. The links you already have keep working, and their clicks are still counted.'],
        ['q' => 'Does a trial turn into a charge?', 'a' => 'No, a trial does not turn into a charge by itself. When payment opens, you will see the price and the terms before you pay.'],
    ];
@endphp

@section('content')
<div class="shell">
    <x-public.page-header eyebrow="Pricing" title="Start free, move up when you need more"
        lead="Prices are per month. You can cancel a plan at any time." />

    <section class="panel" aria-label="Plans">
        @if ($plans->isEmpty())
            <p>We are updating our plans. Please <a class="link" href="{{ route('contact') }}">write to us</a> if you have a question about them.</p>
        @else
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($plans as $plan)
                    <div class="glass flex flex-col p-6">
                        <h2 class="h-card">{{ $plan['name'] }}</h2>
                        <p class="mt-1 text-sm">{{ $plan['description'] }}</p>
                        <p class="mt-5"><span class="text-4xl font-semibold tracking-tight text-ink">{{ $plan['price'] }}</span> <span class="text-sm text-muted">per month</span></p>
                        @if (! $plan['is_free'] && $plan['trial_days'] > 0)
                            <p class="mt-2"><span class="badge badge-accent">{{ $plan['trial_days'] }}-day trial</span></p>
                        @endif
                        <ul class="mt-6 mb-7 grid gap-2.5 text-sm">
                            @foreach ($plan['features'] as $feature)
                                <li class="flex gap-2"><x-ui.icon name="check" class="text-accent !text-xl !leading-5" /> {{ $feature }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ route('register') }}" class="btn {{ $plan['is_free'] ? 'btn-dark' : 'btn-light' }} mt-auto">Create a free account</a>
                    </div>
                @endforeach
            </div>
            <p class="alert mt-6"><x-ui.icon name="info" class="!text-xl !leading-5" /> {{ \App\Support\PublicPlans::PAYMENT_NOTE }}</p>
        @endif
    </section>

    <section class="panel grid gap-8 md:grid-cols-2">
        <div>
            <h2 class="h-section">In every plan</h2>
            <ul class="mt-5 grid gap-2.5">
                @foreach (['Your own slugs', 'Click analytics with bot filtering', 'UTM tags', 'Link previews with your own image', 'Team workspaces'] as $feature)
                    <li class="flex gap-2"><x-ui.icon name="check" class="text-accent" /> {{ $feature }}</li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2 class="h-section">How to start a paid plan</h2>
            <p class="mt-5 max-w-xl leading-relaxed">Create an account first, then open Billing and choose the plan. If you reach your monthly link limit, you can create more links from the start of the next calendar month or after you change plan.</p>
        </div>
    </section>

    <section class="panel grid gap-7 lg:grid-cols-[1fr_1.7fr]">
        <h2 class="h-section">Questions about the plans</h2>
        <x-public.faq :items="$questions" />
    </section>
</div>
@endsection
