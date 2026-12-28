@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
<div class="space-y-5">
    <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
        <x-app.stat-card label="Total links" :value="number_format($totalLinks)" icon="link" />
        <x-app.stat-card label="Active links" :value="number_format($activeLinks)" icon="check" tone="teal" />
        <x-app.stat-card label="Clicks today" :value="number_format($clicksToday)" icon="ads_click" tone="blue" />
        <x-app.stat-card label="Clicks this month" :value="number_format($clicksThisMonth)" icon="bar_chart" tone="amber" />
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <x-app.card title="Clicks, last 14 days" class="lg:col-span-2">
            @if($clicksChart->sum() > 0)
                <x-app.bar-chart :data="$clicksChart" />
            @else
                <p class="py-14 text-center text-sm text-muted">No clicks in the last 14 days.</p>
            @endif
        </x-app.card>

        <x-app.card title="Your plan" class="flex flex-col">
            <x-slot:actions><x-app.plan-badge :plan="$activePlan" /></x-slot:actions>

            @if($subscription?->onTrial())
                <p class="mb-4 text-sm text-body">Trial ends {{ $subscription->trial_ends_at->diffForHumans() }}.</p>
            @endif

            @php
                $limit = (int) $linksLimit;
                $usedPct = $limit > 0 ? min(100, round($linksUsed / $limit * 100)) : 0;
            @endphp
            <p class="text-sm text-muted">Links created this month</p>
            <p class="mt-1 text-2xl font-semibold tracking-tight text-ink">
                {{ number_format($linksUsed) }}
                @if($limit > 0)<span class="text-base font-normal text-muted">of {{ number_format($limit) }}</span>@endif
            </p>
            @if($limit > 0)
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-accent-soft/20" role="progressbar" aria-valuenow="{{ $usedPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Monthly links used">
                    <div @class(['h-full rounded-full', 'bg-danger' => $usedPct >= 90, 'bg-accent-soft' => $usedPct < 90]) style="width: {{ $usedPct }}%"></div>
                </div>
                @if($linksRemaining !== null && $linksRemaining <= 5)
                    <p class="mt-2 text-sm font-medium text-danger">{{ $linksRemaining }} {{ Str::plural('link', $linksRemaining) }} left this month.</p>
                @endif
            @else
                <p class="mt-2 text-sm text-muted">No monthly limit.</p>
            @endif

            <div class="mt-auto pt-6">
                <x-app.button variant="secondary" :href="route('app.billing.plans')" arrow>See plans</x-app.button>
            </div>
        </x-app.card>
    </div>

    <x-app.card title="Recent links">
        @if($recentLinks->isNotEmpty())
            <x-slot:actions>
                <x-app.button variant="secondary" size="sm" :href="route('app.links.index')" arrow>View all links</x-app.button>
            </x-slot:actions>
        @endif

        <div class="divide-y divide-line">
            @forelse($recentLinks as $link)
                <x-link-card :link="$link" class="py-4 first:pt-0 last:pb-0" />
            @empty
                <x-app.empty-state icon="link" title="No links yet">
                    Paste a long URL and get a short one to share.
                    <x-slot:action><x-app.button :href="route('app.links.create')" arrow>Create your first link</x-app.button></x-slot:action>
                </x-app.empty-state>
            @endforelse
        </div>
    </x-app.card>
</div>
@endsection
