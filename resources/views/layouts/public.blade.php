{{--
    Layout of every public page.

    Sections: title, description, content. Leave out "title" to show the app name alone.
    Wrap each block of a page in <section class="panel"> inside <div class="shell">.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-public.head />
    <title>@hasSection('title')@yield('title') | @endif{{ config('app.name') }}</title>
    @hasSection('description')
        <meta name="description" content="@yield('description')" />
    @endif
    @stack('head')
</head>
<body>
    <a href="#main" class="btn btn-dark sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50">Skip to content</a>

    <x-public.header />

    <main id="main" class="pt-3">
        @yield('content')
    </main>

    <x-public.footer />

    @stack('scripts')
</body>
</html>
