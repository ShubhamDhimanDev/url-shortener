@extends('layouts.app')
@section('title', $link->title ?: $link->short_code)
@section('page-title', 'Link details')

@section('content')
@php
    // The summary only lists days that had clicks; fill the rest so gaps show as gaps.
    $counts = array_column($summary['clicks_over_time'], 'count', 'date');
    $daily  = collect(\Carbon\CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()))
        ->mapWithKeys(fn ($day) => [$day->toDateString() => $counts[$day->toDateString()] ?? 0]);
@endphp

<div class="space-y-5">
    <section class="glass flex flex-wrap items-center gap-4 p-5 sm:p-6">
        <x-app.favicon :url="$link->destination_url" class="!size-14" />
        <div class="min-w-0 flex-1 basis-64">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="h-card wrap-anywhere !text-lg">{{ $link->title ?: $link->short_code }}</h2>
                @if($link->isBlocked())
                    <x-app.badge tone="red" icon="block">Blocked</x-app.badge>
                @elseif($link->is_expired)
                    <x-app.badge tone="red" icon="schedule">Expired</x-app.badge>
                @elseif($link->is_active)
                    <x-app.badge tone="green" icon="check">Active</x-app.badge>
                @else
                    <x-app.badge icon="pause">Inactive</x-app.badge>
                @endif
            </div>
            <div class="mt-1 flex items-center gap-1">
                <a href="{{ $link->short_url }}" target="_blank" rel="noopener" class="truncate py-1 text-sm font-medium text-accent hover:underline">{{ $link->short_url }}</a>
                <x-app.copy-button :value="$link->short_url" />
            </div>
            <p class="truncate text-sm text-muted" title="{{ $link->destination_url }}">Goes to {{ $link->destination_url }}</p>
        </div>
        <div class="flex gap-2">
            <x-app.button variant="secondary" icon="edit" :href="route('app.links.edit', $link->ulid)">Edit</x-app.button>
            <x-app.button :href="route('app.analytics.show', $link->ulid)" arrow>Analytics</x-app.button>
        </div>
    </section>

    @if($link->isBlocked())
        <x-app.card title="This link is blocked" icon="block">
            <p class="text-sm">It was marked as harmful, so visitors see a warning page instead of your destination. If you think this is a mistake, ask us to check it.</p>
            <x-app.button class="mt-4" icon="support_agent" :href="route('app.support.create', ['url' => $link->short_url])">Ask for a review</x-app.button>
        </x-app.card>
    @endif

    <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
        <x-app.stat-card label="Clicks" :value="number_format($summary['total_clicks'])" icon="ads_click" />
        <x-app.stat-card label="Unique clicks" :value="number_format($summary['unique_clicks'])" icon="person" tone="blue" />
        <x-app.stat-card label="Top country" :value="$summary['top_countries'][0]['country'] ?? 'None yet'" icon="public" tone="teal" />
        <x-app.stat-card label="Top device" :value="ucfirst($summary['top_devices'][0]['device_type'] ?? 'None yet')" icon="devices" tone="amber" />
    </div>

    <x-app.card title="Clicks per day">
        <x-slot:actions><span class="text-sm text-muted">{{ $from->format('M j') }} to {{ $to->format('M j, Y') }}</span></x-slot:actions>
        @if($summary['total_clicks'] > 0)
            <x-app.bar-chart :data="$daily" />
        @else
            <p class="py-8 text-center text-sm text-muted">No clicks in this period.</p>
        @endif
    </x-app.card>

    <div class="grid gap-5 md:grid-cols-2">
        <x-app.card title="Top countries"><x-app.breakdown :items="$summary['top_countries']" key="country" /></x-app.card>
        <x-app.card title="Top referrers"><x-app.breakdown :items="$summary['top_referrers']" key="referrer_domain" /></x-app.card>
        <x-app.card title="Devices"><x-app.breakdown :items="$summary['top_devices']" key="device_type" capitalize /></x-app.card>
        <x-app.card title="Browsers"><x-app.breakdown :items="$summary['top_browsers']" key="browser" /></x-app.card>
    </div>

    <x-feature-gate feature="qrcode" label="QR code generation">
        <x-app.card title="QR code" icon="qr_code_2">
            <div class="flex flex-wrap items-center gap-6">
                @if($link->qrCode && Storage::disk('local')->exists($link->qrCode->file_path))
                    <div class="rounded-2xl bg-white p-3 shadow-sm">
                        <img src="data:image/{{ $link->qrCode->format === 'svg' ? 'svg+xml' : $link->qrCode->format }};base64,{{ base64_encode(Storage::disk('local')->get($link->qrCode->file_path)) }}"
                             class="size-28 object-contain" alt="QR code for {{ $link->short_url }}">
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-app.button icon="download" :href="route('app.qrcodes.download', $link->ulid)">Download</x-app.button>
                        <x-app.button variant="secondary" icon="palette" :href="route('app.qrcodes.show', $link->ulid)">Customise</x-app.button>
                    </div>
                @else
                    <p class="flex-1 basis-48 text-sm text-muted">Make a QR code that opens this link.</p>
                    <x-app.button :href="route('app.qrcodes.show', $link->ulid)" arrow>Create QR code</x-app.button>
                @endif
            </div>
        </x-app.card>
    </x-feature-gate>

    <x-app.card title="Settings">
        <dl class="grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
            @foreach([
                'Slug'           => $link->short_code,
                'Domain'         => $link->domain?->domain ?? request()->getHost(),
                'Created'        => $link->created_at->format('M j, Y, H:i'),
                'Expires'        => $link->expires_at?->format('M j, Y, H:i') ?? 'Never',
                'Password'       => $link->is_password_protected ? 'On' : 'Off',
                'Bot protection' => $link->is_bot_protection_enabled ? 'On' : 'Off',
                'Shared preview' => $link->hasCustomPreview() ? 'Custom' : 'From the long URL',
                'Public page'    => $link->has_public_page ? 'On' : 'Off',
            ] as $term => $value)
                <div>
                    <dt class="text-muted">{{ $term }}</dt>
                    <dd class="mt-0.5 break-words font-medium text-ink">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        @if($link->has_public_page && ! $link->is_password_protected)
            <p class="mt-5 text-sm"><a href="{{ $link->public_page_url }}" target="_blank" rel="noopener" class="link">Open the public page</a></p>
        @endif
    </x-app.card>
</div>
@endsection
