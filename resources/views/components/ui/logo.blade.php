@props(['tagline' => null])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <span class="grid size-11 flex-none place-items-center rounded-xl bg-white text-ink shadow-(--shadow-pill)" aria-hidden="true">
        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.75" stroke-linecap="round" stroke-linejoin="round">
            <path d="M10 13.5a4.5 4.5 0 0 0 6.4.4l3-3a4.5 4.5 0 0 0-6.4-6.4l-1.2 1.2" />
            <path d="M14 10.5a4.5 4.5 0 0 0-6.4-.4l-3 3a4.5 4.5 0 0 0 6.4 6.4l1.2-1.2" />
        </svg>
    </span>
    <span class="leading-tight">
        <span class="block font-semibold tracking-tight text-ink">{{ config('app.name') }}</span>
        @if ($tagline)
            <span class="block text-xs text-muted">{{ $tagline }}</span>
        @endif
    </span>
</span>
