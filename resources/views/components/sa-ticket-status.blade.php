@props(['ticket'])

@php
    [$label, $classes] = match ($ticket->status) {
        'open'     => ['Needs an answer', 'bg-amber-500/10 text-amber-400'],
        'answered' => ['Answered', 'bg-blue-500/10 text-blue-400'],
        default    => ['Closed', 'bg-slate-500/10 text-slate-400'],
    };
@endphp

<span class="px-2 py-0.5 rounded-full text-xs whitespace-nowrap {{ $classes }}">{{ $label }}</span>
