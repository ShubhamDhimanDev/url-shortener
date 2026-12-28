@php
    // [label, route name, section of the home page to use while that page does not exist, route parameters]
    $columns = [
        'Product' => [
            ['Features', 'features', '#features'],
            ['Pricing', 'pricing', '#pricing'],
            ['Guides', 'guides', null],
            ['Help', 'help', '#faq'],
        ],
        'Company' => [
            ['About', 'about', null],
            ['Contact', 'contact', null],
            ['Report a link', 'contact', null, ['topic' => 'abuse']],
        ],
        'Legal' => [
            ['Privacy', 'privacy', null],
            ['Terms', 'terms', null],
        ],
        'Account' => [
            ['Sign in', 'login', null],
            ['Sign up', 'register', null],
        ],
    ];

    $columns = array_filter(array_map(fn ($links) => array_filter(
        $links,
        fn ($link) => Route::has($link[1]) || $link[2],
    ), $columns));
@endphp

<footer class="shell pb-6">
    <div class="panel">
        <div class="flex flex-wrap justify-between gap-x-16 gap-y-10">
            <a href="{{ route('home') }}" class="self-start rounded-xl"><x-ui.logo tagline="Short links, QR codes and click analytics" /></a>

            <div class="grid w-full grid-cols-2 gap-x-6 gap-y-8 sm:flex sm:w-auto sm:flex-wrap sm:gap-x-14">
                @foreach ($columns as $heading => $links)
                    <div>
                        <h2 class="text-sm font-semibold">{{ $heading }}</h2>
                        <ul class="mt-2 text-sm">
                            @foreach ($links as $link)
                                @php [$label, $name, $anchor, $parameters] = $link + [3 => []]; @endphp
                                <li>
                                    <a class="inline-block min-w-11 py-1.5 pointer-coarse:py-2.5 hover:text-accent" href="{{ Route::has($name) ? route($name, $parameters) : route('home') . $anchor }}">{{ $label }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>

        <p class="mt-10 text-sm text-muted">© {{ date('Y') }} {{ config('app.name') }}</p>
    </div>
</footer>
