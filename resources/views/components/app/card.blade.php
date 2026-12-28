@props(['title' => null, 'icon' => null, 'as' => 'section'])

<{{ $as }} {{ $attributes->class('glass p-5 sm:p-6') }}>
    @if($title)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <h2 class="h-card flex items-center gap-3">
                @if($icon)<x-app.icon-tile :icon="$icon" />@endif
                {{ $title }}
            </h2>
            @isset($actions)<div class="flex items-center gap-2">{{ $actions }}</div>@endisset
        </div>
    @endif
    {{ $slot }}
</{{ $as }}>
