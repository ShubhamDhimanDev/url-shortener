@props(['url'])

<span {{ $attributes->class('flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-white bg-white/80 shadow-sm') }}>
    <img src="https://www.google.com/s2/favicons?domain={{ parse_url($url, PHP_URL_HOST) }}&sz=64" class="size-6 object-contain" loading="lazy" alt=""
         onerror="this.style.display='none'; this.nextElementSibling.classList.remove('!hidden');">
    <x-ui.icon name="link" class="!hidden text-muted" />
</span>
