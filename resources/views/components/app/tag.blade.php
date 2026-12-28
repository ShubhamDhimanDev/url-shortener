@props(['tag'])

<span {{ $attributes->class('inline-flex max-w-full items-center gap-1.5 whitespace-nowrap rounded-full bg-white/70 px-2.5 py-0.5 text-xs font-medium text-body') }}>
    <span class="size-2 shrink-0 rounded-full" style="background-color: {{ $tag->color }}" aria-hidden="true"></span>
    <span class="truncate">{{ $tag->name }}</span>
</span>
