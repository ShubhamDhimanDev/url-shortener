<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-public.head />
    <title>@yield('title', 'Dashboard') | {{ config('app.name') }}</title>

    @stack('styles')
</head>
<body class="min-h-screen" x-data="{ menu: false }" x-on:keydown.escape.window="menu = false">
    <a href="#main" class="sr-only z-50 rounded-full bg-ink px-4 py-2 text-sm text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Skip to content</a>

    <x-app.impersonation-banner />

    <div class="mx-auto flex max-w-[96rem] gap-6 p-3 sm:p-5">

        {{-- Sidebar: a fixed column on wide screens, a drawer below that --}}
        <div class="fixed inset-0 z-30 bg-ink/30 backdrop-blur-sm lg:hidden" x-show="menu" x-cloak x-transition.opacity x-on:click="menu = false"></div>
        <aside id="menu"
               class="glass short:overflow-y-auto fixed inset-y-3 left-3 z-40 flex w-68 flex-col p-4 transition-[transform,visibility] duration-200 max-lg:invisible max-lg:-translate-x-[110%] max-lg:!bg-[#f4f4fb] lg:sticky lg:top-5 lg:h-[calc(100vh-2.5rem)] lg:shrink-0"
               x-bind:class="{ 'max-lg:invisible max-lg:-translate-x-[110%]': ! menu }">
            <div class="flex items-center gap-3 px-2 pb-5 pt-1">
                <a href="{{ route('app.dashboard') }}" class="flex min-w-0 flex-1 items-center gap-3">
                    <x-ui.logo class="min-w-0" />
                </a>
                <x-app.icon-button icon="close" label="Close menu" class="lg:hidden" x-on:click="menu = false" />
            </div>

            @php $memberships = auth()->user()->teamMemberships()->with('team')->get()->filter(fn ($m) => $m->team); @endphp
            @if($memberships->isNotEmpty())
                <form method="POST" action="{{ route('app.teams.switch-context') }}" class="px-1 pb-4">
                    @csrf
                    <label for="workspace" class="sr-only">Workspace</label>
                    <select name="team_id" id="workspace" class="field" onchange="this.form.submit()">
                        <option value="">Personal workspace</option>
                        @foreach($memberships as $membership)
                            <option value="{{ $membership->team_id }}" @selected(session('active_team_id') == $membership->team_id)>{{ $membership->team->name }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="mt-2 text-sm underline">Switch</button></noscript>
                </form>
            @endif

            <nav class="flex-1 space-y-1 overflow-y-auto short:flex-none short:overflow-visible px-1 pb-4" aria-label="Main">
                <x-app-nav-link :href="route('app.dashboard')" icon="grid_view" :active="request()->routeIs('app.dashboard')">Dashboard</x-app-nav-link>
                <x-app-nav-link :href="route('app.links.index')" icon="link" :active="request()->routeIs('app.links.*', 'app.analytics.*', 'app.qrcodes.*')">My links</x-app-nav-link>
                <x-app-nav-link :href="route('app.domains.index')" icon="language" :active="request()->routeIs('app.domains.*')">Domains</x-app-nav-link>
                <x-app-nav-link :href="route('app.teams.index')" icon="groups" :active="request()->routeIs('app.teams.*')">Teams</x-app-nav-link>

                <p class="eyebrow px-4 pb-1 pt-5">Account</p>
                <x-app-nav-link :href="route('app.billing.index')" icon="credit_card" :active="request()->routeIs('app.billing.*')">Billing</x-app-nav-link>
                <x-app-nav-link :href="route('app.profile.edit')" icon="person" :active="request()->routeIs('app.profile.*')">Profile</x-app-nav-link>
                <x-app-nav-link :href="route('app.support.index')" icon="support_agent" :active="request()->routeIs('app.support.*')">Support</x-app-nav-link>
                @role('super_admin')
                    <x-app-nav-link :href="route('super-admin.dashboard')" icon="shield">Super admin</x-app-nav-link>
                @endrole
            </nav>

            <div class="flex items-center gap-3 border-t border-line px-1 pt-4">
                <x-app.user-avatar :user="auth()->user()" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-ink">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs text-muted">{{ auth()->user()->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-app.icon-button type="submit" icon="logout" label="Log out" />
                </form>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="glass-float sticky top-3 z-20 mb-5 flex items-center gap-2.5 px-3 py-3 sm:top-5 sm:gap-3 sm:px-6">
                <x-app.icon-button icon="menu" label="Open menu" class="lg:hidden" aria-controls="menu" x-bind:aria-expanded="menu" x-on:click="menu = true" />
                <h1 class="min-w-0 flex-1 truncate text-lg font-semibold tracking-tight text-ink sm:text-xl">@yield('page-title', 'Dashboard')</h1>
                @unless(request()->routeIs('app.links.create'))
                    <x-app.button :href="route('app.links.create')" size="sm" icon="add" class="max-sm:px-3.5"><span>New<span class="max-[22rem]:sr-only"> link</span></span></x-app.button>
                @endunless
            </header>

            @foreach(['success' => 'check_circle', 'error' => 'error', 'info' => 'info'] as $key => $icon)
                @if(session($key))
                    <div @class(['alert mb-5', 'alert-success' => $key === 'success', 'alert-danger' => $key === 'error']) role="{{ $key === 'error' ? 'alert' : 'status' }}">
                        <x-ui.icon :name="$icon" class="!text-[20px]" />
                        <p>
                            {{ session($key) }}
                            @if($key === 'error' && session('blocked_url'))
                                <a class="font-semibold underline" href="{{ route('app.support.create', ['url' => session('blocked_url')]) }}">Ask us to check it</a>
                            @endif
                        </p>
                    </div>
                @endif
            @endforeach

            @if($errors->any())
                <div class="alert alert-danger mb-5" role="alert">
                    <x-ui.icon name="error" class="!text-[20px]" />
                    <ul class="space-y-0.5">
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <main id="main">
                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
