@props(['value', 'label', 'icon', 'tone' => 'violet'])

<div class="glass flex flex-col gap-4 p-4 sm:p-5">
    <x-app.icon-tile :icon="$icon" :tone="$tone" />
    <div class="min-w-0">
        {{-- A name, such as a country, is smaller than a number and may take two lines. --}}
        <p @class([
            'font-semibold tracking-tight text-ink',
            'truncate text-2xl sm:text-3xl' => is_numeric($value[0] ?? ''),
            'line-clamp-2 text-lg leading-tight break-words sm:text-2xl' => ! is_numeric($value[0] ?? ''),
        ]) title="{{ $value }}">{{ $value }}</p>
        <p class="mt-1 text-sm text-muted">{{ $label }}</p>
    </div>
</div>
