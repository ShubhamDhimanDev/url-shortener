{{--
    Layout of every public page.

    Sections: title, content, and optionally description, canonical, image, image_alt and robots.
    The canonical address of the site's own pages is filled in (see PublicPages). Use "none" as
    the image to show no preview image. Add structured data with <x-seo.json-ld> in the "head" stack.
    Wrap each block of a page in <section class="panel"> inside <div class="shell">.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-public.head />
    @php
        // Sections are escaped already, so the component must not escape them again.
        $section = fn (string $name) => $__env->hasSection($name) ? new \Illuminate\Support\HtmlString(trim($__env->yieldContent($name))) : null;
        $image   = $section('image');
    @endphp
    <x-seo.meta
        :title="$section('title')"
        :description="$section('description')"
        :url="$section('canonical') ?? \App\Support\PublicPages::currentUrl()"
        :image="(string) $image === 'none' ? false : $image"
        :image-alt="$section('image_alt')"
        :robots="$section('robots')" />
    @if ($breadcrumbs = \App\Support\PublicPages::breadcrumbs())
        <x-seo.json-ld :data="[
            '@type'           => 'BreadcrumbList',
            'itemListElement' => array_map(
                fn ($step, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $step[0], 'item' => $step[1]],
                $breadcrumbs,
                array_keys($breadcrumbs),
            ),
        ]" />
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
