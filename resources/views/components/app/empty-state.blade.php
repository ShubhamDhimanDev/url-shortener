@props(['icon', 'title'])

<div {{ $attributes->class('flex flex-col items-center px-4 py-12 text-center') }}>
    <x-app.icon-tile :icon="$icon" class="!size-14 !rounded-2xl" />
    <p class="mt-4 text-base font-semibold text-ink">{{ $title }}</p>
    <div class="mt-1 max-w-sm text-sm text-muted">{{ $slot }}</div>
    @isset($action)<div class="mt-5">{{ $action }}</div>@endisset
</div>
