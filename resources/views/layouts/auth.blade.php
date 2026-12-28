{{-- Sign-in pages, and the page that asks for a link's password. Sections: title, content, footer.
    Search engines only list the pages that set the "canonical" section. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-public.head />
    @php
        // Sections are escaped already, so the component must not escape them again.
        $section   = fn (string $name) => $__env->hasSection($name) ? new \Illuminate\Support\HtmlString(trim($__env->yieldContent($name))) : null;
        $canonical = $section('canonical');
    @endphp
    <x-seo.meta
        :title="$section('title') ?? 'Sign in'"
        :description="$section('description')"
        :url="$canonical"
        :robots="$canonical ? null : 'noindex'" />
    @stack('styles')
</head>
<body>
    <x-app.impersonation-banner />
    {{-- The images stick out of the card, so this clips them at the edge of the screen. --}}
    <div class="overflow-hidden">
    <main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-4 py-10">
        <a href="{{ route('home') }}" class="mb-7 self-center rounded-xl"><x-ui.logo /></a>

        <div class="relative">
            <img src="{{ Vite::asset('resources/images/orb.webp') }}" alt="" width="400" height="400" class="pointer-events-none absolute -top-16 -right-20 size-44 max-w-none" />
            <img src="{{ Vite::asset('resources/images/chain.webp') }}" alt="" width="900" height="900" class="pointer-events-none absolute -bottom-24 -left-32 hidden size-64 max-w-none sm:block" />

            <div class="glass-float p-6 sm:p-9">
                @if (session('status'))
                    <p class="alert alert-success mb-6" role="status">{{ session('status') }}</p>
                @endif
                @if (session('error'))
                    <p class="alert alert-danger mb-6" role="alert">{{ session('error') }}</p>
                @endif

                @yield('content')
            </div>
        </div>

        @hasSection('footer')
            <div class="relative mt-6 text-center text-sm">@yield('footer')</div>
        @endif
    </main>
    </div>

    @stack('scripts')
</body>
</html>
