@props(['icon', 'label', 'href' => null, 'type' => 'button', 'danger' => false])

@php
    $classes = 'inline-flex size-9 pointer-coarse:size-11 shrink-0 items-center justify-center rounded-full border border-white/80 bg-white/60 text-muted shadow-sm transition hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent '
        . ($danger ? 'hover:text-danger' : 'hover:text-accent');
@endphp

@if($href)
    <a href="{{ $href }}" title="{{ $label }}" aria-label="{{ $label }}" {{ $attributes->class($classes) }}><span class="material-symbols-outlined !text-[18px]" aria-hidden="true">{{ $icon }}</span></a>
@else
    <button type="{{ $type }}" title="{{ $label }}" aria-label="{{ $label }}" {{ $attributes->class($classes) }}><span class="material-symbols-outlined !text-[18px]" aria-hidden="true">{{ $icon }}</span></button>
@endif
