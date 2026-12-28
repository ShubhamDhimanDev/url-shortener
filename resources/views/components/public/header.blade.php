@php
    // A section of the home page is used until the page itself exists.
    $to = fn (string $name, string $anchor) => Route::has($name) ? route($name) : route('home') . $anchor;

    $links = array_filter([
        ['Home', route('home'), 'home'],
        ['Features', $to('features', '#features'), 'features'],
        ['How it works', route('home') . '#how-it-works', null],
        ['Pricing', $to('pricing', '#pricing'), 'pricing'],
        ['Help', $to('help', '#faq'), 'help'],
        Route::has('contact') ? ['Contact', route('contact'), 'contact'] : null,
    ]);
    $isCurrent = fn (?string $name) => $name && request()->routeIs($name);
@endphp

<header class="sticky top-3 z-40 pt-3" x-data="{ open: false }" @keydown.escape.window="open = false">
    <div class="shell relative">
        <div class="glass-float flex items-center justify-between gap-2 rounded-panel sm:gap-4 p-2.5 sm:px-4">
            <a href="{{ route('home') }}" class="min-w-0 rounded-xl"><x-ui.logo tagline="Short links and QR codes" class="min-w-0" /></a>

            <nav class="hidden items-center gap-0.5 lg:flex" aria-label="Main">
                @foreach ($links as [$label, $url, $name])
                    <a href="{{ $url }}" class="nav-link" @if ($isCurrent($name)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex shrink-0 items-center gap-1.5">
                @auth
                    <a href="{{ route('app.dashboard') }}" class="btn btn-light btn-sm max-sm:px-3.5">Dashboard <x-ui.icon name="arrow_outward" class="max-sm:hidden!" /></a>
                @else
                    <a href="{{ route('login') }}" class="nav-link hidden sm:block">Sign in</a>
                    <a href="{{ route('register') }}" class="btn btn-light btn-sm hidden sm:inline-flex">Sign up <x-ui.icon name="arrow_outward" /></a>
                @endauth
                <button type="button" class="btn btn-light btn-icon lg:hidden" @click="open = !open" :aria-expanded="open" aria-controls="mobile-menu" aria-label="Menu">
                    <x-ui.icon name="menu" x-text="open ? 'close' : 'menu'" />
                </button>
            </div>
        </div>

        <nav id="mobile-menu" x-show="open" x-cloak x-transition.opacity.duration.150ms class="glass-float absolute inset-x-4 mt-2 grid max-h-[calc(100dvh-7.5rem)] gap-1 overflow-y-auto bg-[#f4f4fb]! p-3 md:inset-x-6 lg:hidden" aria-label="Main, mobile">
            @foreach ($links as [$label, $url, $name])
                <a href="{{ $url }}" class="nav-link py-3" @click="open = false">{{ $label }}</a>
            @endforeach
            @guest
                <div class="mt-2 grid grid-cols-2 gap-2 sm:hidden">
                    <a href="{{ route('login') }}" class="btn btn-light">Sign in</a>
                    <a href="{{ route('register') }}" class="btn btn-dark">Sign up</a>
                </div>
            @endguest
        </nav>
    </div>
</header>
