@props(['href', 'icon', 'active' => false])

<a href="{{ $href }}" @if($active) aria-current="page" @endif
   @class([
       'flex items-center gap-3 rounded-full px-4 py-2.5 text-sm transition',
       'bg-white font-semibold text-ink shadow-[0_4px_16px_rgba(99,102,180,0.14)]' => $active,
       'font-medium text-muted hover:bg-white/60 hover:text-ink' => ! $active,
   ])>
    <span @class(['material-symbols-outlined !text-[20px] shrink-0', 'text-accent' => $active]) aria-hidden="true">{{ $icon }}</span>
    <span>{{ $slot }}</span>
    @if($active)<span class="ml-auto size-1.5 rounded-full bg-accent-soft" aria-hidden="true"></span>@endif
</a>
