@props(['items', 'key', 'fallback' => 'Unknown', 'capitalize' => false])

{{-- A ranked list with a bar for each row's share of the largest row. --}}
@php $max = max(1, (int) collect($items)->max('count')); @endphp

@forelse($items as $item)
    <div class="mb-3 last:mb-0">
        <div class="mb-1.5 flex justify-between gap-4 text-sm">
            <span @class(['truncate text-body', 'capitalize' => $capitalize])>{{ $item[$key] ?: $fallback }}</span>
            <span class="font-semibold tabular-nums text-ink">{{ number_format($item['count']) }}</span>
        </div>
        <div class="h-1.5 overflow-hidden rounded-full bg-accent-soft/20">
            <div class="h-full rounded-full bg-accent-soft" style="width: {{ round($item['count'] / $max * 100, 1) }}%"></div>
        </div>
    </div>
@empty
    <p class="text-sm text-muted">No clicks in this period.</p>
@endforelse
