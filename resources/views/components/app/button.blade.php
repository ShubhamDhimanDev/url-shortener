@props(['variant' => 'primary', 'href' => null, 'icon' => null, 'arrow' => false, 'size' => 'md', 'type' => 'button'])

@php
    $classes = \Illuminate\Support\Arr::toCssClasses([
        'btn',
        ['primary' => 'btn-dark', 'secondary' => 'btn-light', 'danger' => 'btn-light !text-danger', 'danger-solid' => 'btn-danger'][$variant],
        'btn-sm' => $size === 'sm',
    ]);
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
@endif
        @if($icon)<x-ui.icon :name="$icon" />@endif
        {{ $slot }}
        @if($arrow)<x-ui.icon name="arrow_outward" />@endif
@if($href)
    </a>
@else
    </button>
@endif
