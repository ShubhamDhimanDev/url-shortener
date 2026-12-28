@extends('layouts.app')
@section('title', 'Edit link: ' . ($link->title ?: $link->short_code))
@section('page-title', 'Edit link')

@section('content')
<div class="max-w-3xl">
    @php $features = \App\Services\FeatureService::for($team ?? auth()->user()); @endphp

    <form method="POST" action="{{ route('app.links.update', $link->ulid) }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="glass flex flex-wrap items-center gap-2 p-4 sm:px-6">
            <span class="text-sm text-muted">Short link</span>
            <div class="flex max-w-full min-w-0 items-center gap-1">
                <a href="{{ $link->short_url }}" target="_blank" rel="noopener" class="truncate py-1 text-sm font-medium text-accent hover:underline">{{ $link->short_url }}</a>
                <x-app.copy-button :value="$link->short_url" />
            </div>
        </div>

        <x-app.card title="Destination" icon="link">
            <div class="space-y-4">
                <x-app.field label="Long URL" name="destination_url" required>
                    <input type="url" name="destination_url" id="destination_url" value="{{ old('destination_url', $link->destination_url) }}" placeholder="https://example.com/your-long-url" required class="field">
                </x-app.field>
                <x-app.field label="Title" name="title" hint="Only you see this. It helps you find the link later.">
                    <input type="text" name="title" id="title" value="{{ old('title', $link->title) }}" class="field">
                </x-app.field>
            </div>
        </x-app.card>

        @include('app.links._preview-fields', ['link' => $link])

        @if($tags->isNotEmpty())
            <x-app.card title="Tags" icon="label">
                {{-- The empty value lets the last tag be removed: unticked boxes send nothing. --}}
                <input type="hidden" name="tag_ids" value="">
                <div class="flex flex-wrap gap-2">
                    @foreach($tags as $tag)
                        <label class="max-w-full cursor-pointer">
                            <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" @checked(in_array($tag->id, old('tag_ids', $selectedTagIds) ?: [])) class="peer sr-only">
                            <x-app.tag :tag="$tag" class="!px-4 !py-2 !text-sm ring-1 ring-white transition peer-checked:bg-white peer-checked:ring-2 peer-checked:ring-accent peer-focus-visible:ring-2 peer-focus-visible:ring-accent" />
                        </label>
                    @endforeach
                </div>
            </x-app.card>
        @endif

        <x-app.card title="Access" icon="shield">
            <div class="grid gap-4 md:grid-cols-2">
                <x-app.field label="Expiry date" name="expires_at">
                    @if($features->can('link_expiry') || $link->expires_at)
                        <input type="datetime-local" name="expires_at" id="expires_at" value="{{ old('expires_at', $link->expires_at?->format('Y-m-d\TH:i')) }}" class="field">
                    @else
                        <x-app.locked>Not in your plan.</x-app.locked>
                    @endif
                </x-app.field>
                <x-app.field label="Password" name="password">
                    @if($features->can('password_protected_links') || $link->is_password_protected)
                        <input type="password" name="password" id="password" autocomplete="new-password" class="field"
                               placeholder="{{ $link->is_password_protected ? 'Leave blank to keep the current one' : 'Leave blank for no password' }}">
                        @if($link->is_password_protected)
                            <label class="mt-3 flex items-center gap-2 text-sm text-body">
                                <input type="checkbox" name="remove_password" value="1" @checked(old('remove_password')) class="check"> Remove the password
                            </label>
                        @endif
                    @else
                        <x-app.locked>Not in your plan.</x-app.locked>
                    @endif
                </x-app.field>
                <x-app.toggle name="is_active" label="Link is active" hint="Visitors can't use the link while this is off." :checked="$link->is_active" />
                <x-app.toggle name="is_bot_protection_enabled" label="Bot protection" :checked="$link->is_bot_protection_enabled" />
            </div>
        </x-app.card>

        <details class="glass group" @if($link->utm_source || $link->utm_medium || $link->utm_campaign || $errors->hasAny(['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'])) open @endif>
            <summary class="flex cursor-pointer list-none items-center gap-3 p-5 text-base font-semibold tracking-tight text-ink sm:p-6 [&::-webkit-details-marker]:hidden">
                <x-app.icon-tile icon="campaign" />
                Campaign tracking (UTM)
                <x-ui.icon name="expand_more" class="ml-auto text-muted transition-transform group-open:rotate-180" />
            </summary>
            <div class="grid gap-4 px-5 pb-6 sm:px-6 md:grid-cols-2">
                @foreach(['utm_source' => ['Source', 'google'], 'utm_medium' => ['Medium', 'email'], 'utm_campaign' => ['Campaign', 'spring-sale'], 'utm_term' => ['Term', 'running shoes'], 'utm_content' => ['Content', 'header-button']] as $field => [$label, $example])
                    <x-app.field :label="$label" :name="$field">
                        <input type="text" name="{{ $field }}" id="{{ $field }}" value="{{ old($field, $link->$field) }}" placeholder="{{ $example }}" autocapitalize="none" autocorrect="off" spellcheck="false" class="field">
                    </x-app.field>
                @endforeach
            </div>
        </details>

        <div class="flex items-center justify-end gap-3">
            <x-app.button variant="secondary" :href="route('app.links.show', $link->ulid)">Cancel</x-app.button>
            <x-app.button type="submit">Save changes</x-app.button>
        </div>
    </form>
</div>
@endsection
