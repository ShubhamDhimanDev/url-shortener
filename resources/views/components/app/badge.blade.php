@props(['tone' => 'neutral', 'icon' => null])

@php
    $tones = ['violet' => 'badge-accent', 'blue' => 'badge-accent', 'green' => 'badge-success', 'amber' => 'badge-warning', 'red' => 'badge-danger'];
@endphp

<span {{ $attributes->class(['badge', $tones[$tone] ?? '']) }}>
    @if($icon)<x-ui.icon :name="$icon" class="!text-[14px]" />@endif
    {{ $slot }}
</span>
