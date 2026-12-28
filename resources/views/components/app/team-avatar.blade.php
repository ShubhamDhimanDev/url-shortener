@props(['team'])

<span {{ $attributes->class('flex size-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-violet-200 to-blue-200 text-sm font-semibold text-violet-900 ring-1 ring-white') }} aria-hidden="true">{{ mb_strtoupper(mb_substr($team->name, 0, 2)) }}</span>
