@extends('layouts.app')
@section('title', 'Add a domain')
@section('page-title', 'Add a domain')

@section('content')
<div class="grid max-w-5xl items-start gap-5 lg:grid-cols-[1fr_20rem]">
    <x-app.card title="Your domain" icon="language">
        <form method="POST" action="{{ route('app.domains.store') }}" class="space-y-5">
            @csrf
            <x-app.field label="Domain name" name="domain" hint="A subdomain (links.yourdomain.com) or a root domain (yourdomain.com)." required>
                <input type="text" name="domain" id="domain" value="{{ old('domain') }}" placeholder="links.yourdomain.com" required autocapitalize="none" spellcheck="false" class="field">
            </x-app.field>

            @php $canSubdomain = \App\Services\FeatureService::for($team ?? auth()->user())->can('custom_subdomain'); @endphp
            <fieldset>
                <legend class="field-label">Type</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach(['custom_domain' => ['Custom domain', true], 'custom_subdomain' => ['Platform subdomain', $canSubdomain]] as $value => [$label, $allowed])
                        <label @class(['flex items-center gap-3 rounded-2xl border border-white bg-white/50 px-4 py-3 text-sm font-medium has-checked:bg-white has-checked:ring-2 has-checked:ring-accent', 'cursor-pointer text-body' => $allowed, 'text-muted' => ! $allowed])>
                            <input type="radio" name="type" value="{{ $value }}" @checked(old('type', 'custom_domain') === $value) @disabled(! $allowed) class="accent-accent">
                            <span>{{ $label }}@unless($allowed)<span class="block text-xs font-normal">Not in your plan</span>@endunless</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="flex justify-end gap-3">
                <x-app.button variant="secondary" :href="route('app.domains.index')">Cancel</x-app.button>
                <x-app.button type="submit" arrow>Add domain</x-app.button>
            </div>
        </form>
    </x-app.card>

    <x-app.card title="How it works">
        <ol class="space-y-4 text-sm text-body">
            @foreach([
                'Add your domain here.',
                'At your DNS provider, add the TXT record we show you.',
                'Come back and press Verify.',
                'Point a CNAME record at ' . request()->getHost() . '.',
            ] as $step)
                <li class="flex gap-3">
                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-semibold text-accent shadow-sm">{{ $loop->iteration }}</span>
                    <span class="pt-1">{{ $step }}</span>
                </li>
            @endforeach
        </ol>
    </x-app.card>
</div>
@endsection
