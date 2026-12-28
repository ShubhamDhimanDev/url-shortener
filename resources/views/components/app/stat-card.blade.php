@props(['value', 'label', 'icon', 'tone' => 'violet'])

<div class="glass flex flex-col gap-4 p-4 sm:p-5">
    <x-app.icon-tile :icon="$icon" :tone="$tone" />
    <div class="min-w-0">
        <p class="truncate text-2xl font-semibold tracking-tight text-ink sm:text-3xl" title="{{ $value }}">{{ $value }}</p>
        <p class="mt-1 text-sm text-muted">{{ $label }}</p>
    </div>
</div>
