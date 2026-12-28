@extends('layouts.app')
@section('title', 'Domains')
@section('page-title', 'Domains')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">Use your own domain for short links.</p>
        <x-app.button variant="secondary" icon="add" :href="route('app.domains.create')">Add domain</x-app.button>
    </div>

    @forelse($domains as $domain)
        <x-app.card>
            <div class="flex flex-wrap items-center gap-4">
                <x-app.icon-tile icon="language" :tone="$domain->is_verified ? 'teal' : 'amber'" />
                <div class="min-w-0 flex-1 basis-56">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="break-all text-base font-semibold text-ink">{{ $domain->domain }}</h2>
                        @if($domain->is_verified)
                            <x-app.badge tone="green" icon="check">Verified</x-app.badge>
                        @else
                            <x-app.badge tone="amber" icon="schedule">Waiting for DNS</x-app.badge>
                        @endif
                        @if($domain->ssl_status === 'active')
                            <x-app.badge tone="blue" icon="lock">SSL active</x-app.badge>
                        @elseif($domain->ssl_status === 'failed')
                            <x-app.badge tone="red" icon="error">SSL failed</x-app.badge>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-muted">
                        {{ $domain->type === 'custom_subdomain' ? 'Platform subdomain' : 'Custom domain' }},
                        {{ $domain->links_count }} {{ Str::plural('link', $domain->links_count) }}, added {{ $domain->created_at->diffForHumans() }}
                    </p>
                </div>
                <div class="flex gap-2">
                    @unless($domain->is_verified)
                        <form method="POST" action="{{ route('app.domains.verify', $domain) }}">
                            @csrf
                            <x-app.button type="submit">Verify</x-app.button>
                        </form>
                    @endunless
                    <form method="POST" action="{{ route('app.domains.destroy', $domain) }}"
                          onsubmit="return confirm({{ Js::from('Remove ' . $domain->domain . '?') }})">
                        @csrf @method('DELETE')
                        <x-app.button type="submit" variant="danger">Remove</x-app.button>
                    </form>
                </div>
            </div>

            @unless($domain->is_verified)
                <div class="mt-5 rounded-2xl border border-white bg-white/50 p-4 text-sm">
                    <p class="font-medium text-ink">Add this DNS record, then press Verify</p>
                    <dl class="mt-3 grid gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]">
                        <dt class="text-muted">Type</dt>
                        <dd class="font-mono text-ink">TXT</dd>
                        <dt class="text-muted">Name</dt>
                        <dd class="flex items-center gap-1 font-mono text-ink"><span class="break-all">_verify.{{ $domain->domain }}</span><x-app.copy-button :value="'_verify.' . $domain->domain" label="Copy record name" /></dd>
                        <dt class="text-muted">Value</dt>
                        <dd class="flex items-center gap-1 font-mono text-ink"><span class="break-all">{{ $domain->verification_token }}</span><x-app.copy-button :value="$domain->verification_token" label="Copy record value" /></dd>
                    </dl>
                </div>
            @endunless
        </x-app.card>
    @empty
        <x-app.card>
            <x-app.empty-state icon="language" title="No domains yet">
                Add a domain you own to put your name in every short link.
                <x-slot:action><x-app.button :href="route('app.domains.create')" arrow>Add your first domain</x-app.button></x-slot:action>
            </x-app.empty-state>
        </x-app.card>
    @endforelse

    {{ $domains->links('components.app.pagination') }}
</div>
@endsection
