@props(['data', 'label' => 'Clicks per day', 'height' => 'h-44'])

{{-- $data: a list of date (Y-m-d) => count, one entry for every day shown. --}}
@php
    $data = collect($data);
    $max  = max(1, (int) $data->max());
    $fmt  = fn ($date) => \Illuminate\Support\Carbon::parse($date)->format('M j');
@endphp

<figure {{ $attributes }}>
    <div class="flex gap-3">
        <div class="flex {{ $height }} flex-col justify-between text-right text-xs tabular-nums text-muted" aria-hidden="true">
            <span class="-translate-y-1/2">{{ number_format($max) }}</span>
            <span class="translate-y-1/2">0</span>
        </div>
        <div class="min-w-0 flex-1">
            {{-- Touch has no hover, so a tap or a sideways drag shows the count of the day under the finger. --}}
            <div @class([
                    'relative flex touch-pan-y items-stretch border-b border-line',
                    $height,
                    'gap-0.5'            => $data->count() <= 31,
                    'gap-px sm:gap-0.5'  => $data->count() > 31 && $data->count() <= 92,
                 ]) aria-hidden="true"
                 x-data="{
                    day: null,
                    pick(event) {
                        if (event.pointerType === 'mouse') return;
                        const box = $root.getBoundingClientRect();
                        const day = Math.floor((event.clientX - box.left) / box.width * {{ $data->count() }});
                        this.day  = Math.min(Math.max(day, 0), {{ $data->count() - 1 }});
                    },
                 }"
                 x-on:pointerdown="pick($event)" x-on:pointermove="pick($event)" x-on:click.outside="day = null">
                <span class="pointer-events-none absolute inset-x-0 top-0 border-t border-line"></span>
                @foreach($data as $date => $count)
                    <div class="group relative flex min-w-0 flex-1 items-end justify-center">
                        @if($count > 0)
                            <span class="w-full max-w-6 rounded-t bg-accent-soft transition-colors group-hover:bg-accent" style="height: {{ max($count / $max * 100, 2) }}%"></span>
                        @endif
                        <span @class([
                            'pointer-events-none absolute bottom-full z-10 mb-1 hidden whitespace-nowrap rounded-lg bg-ink px-2 py-1 text-xs text-white group-hover:block',
                            'left-0' => $loop->index < $loop->count / 4,
                            'right-0' => $loop->index >= $loop->count * 3 / 4,
                        ]) x-bind:class="{ 'block!': day === {{ $loop->index }} }">{{ $fmt($date) }}: <strong>{{ number_format($count) }}</strong></span>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex justify-between text-xs text-muted" aria-hidden="true">
                <span>{{ $fmt($data->keys()->first()) }}</span>
                <span>{{ $fmt($data->keys()->last()) }}</span>
            </div>
        </div>
    </div>
    <table class="sr-only">
        <caption>{{ $label }}</caption>
        <thead><tr><th>Date</th><th>Clicks</th></tr></thead>
        <tbody>
            @foreach($data as $date => $count)<tr><td>{{ $date }}</td><td>{{ $count }}</td></tr>@endforeach
        </tbody>
    </table>
</figure>
