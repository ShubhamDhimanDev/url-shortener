@extends('layouts.app')
@section('title', 'Create link')
@section('page-title', 'Create a link')

@section('content')
<div class="max-w-3xl">
    @php $features = \App\Services\FeatureService::for($team ?? auth()->user()); @endphp

    <form method="POST" action="{{ route('app.links.store') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf

        <x-app.card title="Destination" icon="link">
            <div class="space-y-4">
                <x-app.field label="Long URL" name="destination_url" required>
                    <input type="url" name="destination_url" id="destination_url" value="{{ old('destination_url') }}" placeholder="https://example.com/your-long-url" required class="field">
                </x-app.field>
                <x-app.field label="Title" name="title" hint="Only you see this. It helps you find the link later.">
                    <input type="text" name="title" id="title" value="{{ old('title') }}" class="field">
                </x-app.field>
            </div>
        </x-app.card>

        <x-app.card title="Short link" icon="tune">
            <div class="grid gap-4 sm:grid-cols-2">
                @if($domains->isNotEmpty())
                    <x-app.field label="Domain" name="domain_id">
                        <select name="domain_id" id="domain_id" class="field">
                            <option value="">{{ request()->getHost() }}</option>
                            @foreach($domains as $domain)
                                <option value="{{ $domain->id }}" @selected(old('domain_id') == $domain->id)>{{ $domain->domain }}</option>
                            @endforeach
                        </select>
                    </x-app.field>
                @endif
                <x-app.field label="Custom slug" name="short_code" hint="Leave blank to get one automatically. Letters, numbers, hyphens and underscores.">
                    <input type="text" name="short_code" id="short_code" value="{{ old('short_code') }}" placeholder="my-slug" autocapitalize="none" autocorrect="off" spellcheck="false" class="field">
                </x-app.field>
            </div>
        </x-app.card>

        @include('app.links._preview-fields', ['link' => null])

        @if($tags->isNotEmpty())
            <x-app.card title="Tags" icon="label">
                {{-- The empty value lets the last tag be removed: unticked boxes send nothing. --}}
                <input type="hidden" name="tag_ids" value="">
                <div class="flex flex-wrap gap-2">
                    @foreach($tags as $tag)
                        <label class="max-w-full cursor-pointer">
                            <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" @checked(in_array($tag->id, old('tag_ids', []) ?: [])) class="peer sr-only">
                            <x-app.tag :tag="$tag" class="!px-4 !py-2 !text-sm ring-1 ring-white transition peer-checked:bg-white peer-checked:ring-2 peer-checked:ring-accent peer-focus-visible:ring-2 peer-focus-visible:ring-accent" />
                        </label>
                    @endforeach
                </div>
            </x-app.card>
        @endif

        <x-app.card title="Access" icon="shield">
            <div class="grid gap-4 md:grid-cols-2">
                <x-app.field label="Expiry date" name="expires_at">
                    @if($features->can('link_expiry'))
                        <input type="datetime-local" name="expires_at" id="expires_at" value="{{ old('expires_at') }}" class="field">
                    @else
                        <x-app.locked>Not in your plan.</x-app.locked>
                    @endif
                </x-app.field>
                <x-app.field label="Password" name="password">
                    @if($features->can('password_protected_links'))
                        <input type="password" name="password" id="password" placeholder="Leave blank for no password" autocomplete="new-password" class="field">
                    @else
                        <x-app.locked>Not in your plan.</x-app.locked>
                    @endif
                </x-app.field>
                <div class="md:col-span-2">
                    <x-app.toggle name="is_bot_protection_enabled" label="Bot protection" />
                </div>
            </div>
        </x-app.card>

        <details class="glass group">
            <summary class="flex cursor-pointer list-none items-center gap-3 p-5 text-base font-semibold tracking-tight text-ink sm:p-6 [&::-webkit-details-marker]:hidden">
                <x-app.icon-tile icon="campaign" />
                Campaign tracking (UTM)
                <x-ui.icon name="expand_more" class="ml-auto text-muted transition-transform group-open:rotate-180" />
            </summary>
            <div class="grid gap-4 px-5 pb-6 sm:px-6 md:grid-cols-2">
                @foreach(['utm_source' => ['Source', 'google'], 'utm_medium' => ['Medium', 'email'], 'utm_campaign' => ['Campaign', 'spring-sale'], 'utm_term' => ['Term', 'running shoes'], 'utm_content' => ['Content', 'header-button']] as $field => [$label, $example])
                    <x-app.field :label="$label" :name="$field">
                        <input type="text" name="{{ $field }}" id="{{ $field }}" value="{{ old($field) }}" placeholder="{{ $example }}" autocapitalize="none" autocorrect="off" spellcheck="false" class="field">
                    </x-app.field>
                @endforeach
            </div>
        </details>

        @if($features->can('meta_tracking') || $features->can('google_tracking'))
        <details class="glass group">
            <summary class="flex cursor-pointer list-none items-center gap-3 p-5 text-base font-semibold tracking-tight text-ink sm:p-6 [&::-webkit-details-marker]:hidden">
                <x-app.icon-tile icon="analytics" />
                Pixel and tag tracking
                <x-ui.icon name="expand_more" class="ml-auto text-muted transition-transform group-open:rotate-180" />
            </summary>
            <div class="grid gap-4 px-5 pb-6 sm:px-6 md:grid-cols-2">
                @if($features->can('meta_tracking'))
                    <x-app.field label="Meta Pixel ID" name="meta_pixel_id">
                        <input type="text" name="meta_pixel_id" id="meta_pixel_id" value="{{ old('meta_pixel_id') }}" placeholder="123456789012345" class="field">
                    </x-app.field>
                @endif
                @if($features->can('google_tracking'))
                    <x-app.field label="Google tag ID" name="google_tag_id">
                        <input type="text" name="google_tag_id" id="google_tag_id" value="{{ old('google_tag_id') }}" placeholder="G-XXXXXXXXXX" class="field">
                    </x-app.field>
                @endif
            </div>
        </details>
        @endif

        <div class="flex items-center justify-end gap-3">
            <x-app.button variant="secondary" :href="route('app.links.index')">Cancel</x-app.button>
            <x-app.button type="submit" arrow>Create link</x-app.button>
        </div>
    </form>
</div>
@endsection
