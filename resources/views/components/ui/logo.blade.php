@props(['tagline' => null])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <img src="/favicon.svg" width="44" height="44" class="size-11 flex-none rounded-[10px] shadow-(--shadow-pill) ring-1 ring-accent/35" alt="" />
    <span class="min-w-0 leading-tight">
        <span class="block font-semibold tracking-tight text-ink">{{ config('app.name') }}</span>
        @if ($tagline)
            <span class="block text-xs text-muted max-[22rem]:hidden">{{ $tagline }}</span>
        @endif
    </span>
</span>
