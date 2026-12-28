@extends('layouts.app')
@section('title', 'Analytics: ' . ($link->title ?: $link->short_code))
@section('page-title', 'Link analytics')

@section('content')
@php
    // The summary only lists days that had clicks; fill the rest so gaps show as gaps.
    $counts = array_column($summary['clicks_over_time'], 'count', 'date');
    $daily  = collect(\Carbon\CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()))
        ->mapWithKeys(fn ($day) => [$day->toDateString() => $counts[$day->toDateString()] ?? 0]);
@endphp

<div class="space-y-5">
    <section class="glass flex flex-wrap items-end justify-between gap-5 p-5 sm:p-6">
        <div class="min-w-0">
            <a href="{{ route('app.links.show', $link->ulid) }}" class="-mt-2 inline-flex items-center gap-1 py-2 text-sm text-muted hover:text-accent">
                <x-ui.icon name="arrow_back" class="!text-[16px]" /> Link details
            </a>
            <h2 class="line-clamp-2 break-words h-card !text-lg">{{ $link->title ?: $link->short_code }}</h2>
            <a href="{{ $link->short_url }}" target="_blank" rel="noopener" class="block truncate py-1 text-sm font-medium text-accent hover:underline">{{ $link->short_url }}</a>
        </div>

        <form method="GET" action="{{ route('app.analytics.show', $link->ulid) }}" class="grid w-full grid-cols-2 items-end gap-3 sm:flex sm:w-auto">
            <div>
                <label for="from" class="field-label">From</label>
                <input type="date" name="from" id="from" value="{{ $from->toDateString() }}" class="field">
            </div>
            <div>
                <label for="to" class="field-label">To</label>
                <input type="date" name="to" id="to" value="{{ $to->toDateString() }}" class="field">
            </div>
            <x-app.button type="submit" class="col-span-2">Apply</x-app.button>
        </form>
    </section>

    <div class="grid grid-cols-2 gap-3 sm:gap-5">
        <x-app.stat-card label="Clicks" :value="number_format($summary['total_clicks'])" icon="ads_click" />
        <x-app.stat-card label="Unique clicks" :value="number_format($summary['unique_clicks'])" icon="person" tone="blue" />
    </div>

    <x-app.card title="Clicks per day">
        @if($summary['total_clicks'] > 0)
            <x-app.bar-chart :data="$daily" height="h-52" />
        @else
            <p class="py-8 text-center text-sm text-muted">No clicks in this period.</p>
        @endif
        <p class="mt-4 text-xs text-muted">Clicks from known bots are left out.</p>
    </x-app.card>

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        <x-app.card title="Top countries"><x-app.breakdown :items="$summary['top_countries']" key="country" /></x-app.card>
        <x-app.card title="Devices"><x-app.breakdown :items="$summary['top_devices']" key="device_type" capitalize /></x-app.card>
        <x-app.card title="Browsers"><x-app.breakdown :items="$summary['top_browsers']" key="browser" /></x-app.card>
        <x-app.card title="Operating systems"><x-app.breakdown :items="$summary['top_os']" key="os" /></x-app.card>
        <x-app.card title="Top referrers" class="md:col-span-2"><x-app.breakdown :items="$summary['top_referrers']" key="referrer_domain" /></x-app.card>
    </div>

    <x-feature-gate feature="campaign_tracking">
        <x-app.card title="Campaigns">
            @if($summary['top_campaigns'])
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-line text-left text-muted">
                            <tr>
                                <th class="pb-2 pr-4 font-medium">Campaign</th>
                                <th class="pb-2 pr-4 font-medium">Source</th>
                                <th class="pb-2 pr-4 font-medium">Medium</th>
                                <th class="pb-2 text-right font-medium">Clicks</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-body">
                            @foreach($summary['top_campaigns'] as $item)
                                <tr>
                                    <td class="py-3 pr-4 font-medium text-ink">{{ $item['utm_campaign'] }}</td>
                                    <td class="py-3 pr-4">{{ $item['utm_source'] ?: 'Not set' }}</td>
                                    <td class="py-3 pr-4">{{ $item['utm_medium'] ?: 'Not set' }}</td>
                                    <td class="py-3 text-right font-semibold tabular-nums text-ink">{{ number_format($item['count']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-muted">No clicks with a campaign in this period.</p>
            @endif
        </x-app.card>
    </x-feature-gate>
</div>
@endsection
