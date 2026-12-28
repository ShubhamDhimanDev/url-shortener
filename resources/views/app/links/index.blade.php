@extends('layouts.app')
@section('title', 'My links')
@section('page-title', 'My links')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('app.links.index') }}" class="glass flex flex-wrap items-end gap-3 p-4 sm:p-5">
        <div class="w-full lg:w-auto lg:min-w-56 lg:flex-1">
            <label for="search" class="field-label">Search</label>
            <input type="search" name="search" id="search" value="{{ request('search') }}" placeholder="Title, URL or slug" class="field">
        </div>

        <div class="min-w-36 flex-1 sm:flex-none">
            <label for="status" class="field-label">Status</label>
            <select name="status" id="status" class="field">
                <option value="">All</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive or expired</option>
            </select>
        </div>
        @if($tags->isNotEmpty())
        <div class="min-w-36 flex-1 sm:flex-none">
            <label for="tag_id" class="field-label">Tag</label>
            <select name="tag_id" id="tag_id" class="field">
                <option value="">All tags</option>
                @foreach($tags as $tag)
                    <option value="{{ $tag->id }}" @selected(request('tag_id') == $tag->id)>{{ $tag->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        @if($domains->isNotEmpty())
        <div class="min-w-36 flex-1 sm:flex-none">
            <label for="domain_id" class="field-label">Domain</label>
            <select name="domain_id" id="domain_id" class="field">
                <option value="">All domains</option>
                @foreach($domains as $domain)
                    <option value="{{ $domain->id }}" @selected(request('domain_id') == $domain->id)>{{ $domain->domain }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="min-w-36 flex-1 sm:flex-none">
            <label for="sort" class="field-label">Sort by</label>
            <select name="sort" id="sort" class="field">
                @foreach(['latest' => 'Newest first', 'oldest' => 'Oldest first', 'clicks' => 'Most clicks', 'title' => 'Title A to Z'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('sort', 'latest') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex gap-2">
            <x-app.button type="submit">Filter</x-app.button>
            @if(request()->hasAny(['search', 'status', 'tag_id', 'domain_id', 'sort']))
                <x-app.button variant="secondary" :href="route('app.links.index')">Clear</x-app.button>
            @endif
        </div>
    </form>

    @forelse($links as $link)
        <x-link-card :link="$link" class="glass p-4 sm:p-5" />
    @empty
        <x-app.card>
            @if(request()->hasAny(['search', 'status', 'tag_id', 'domain_id']))
                <x-app.empty-state icon="search_off" title="No links match your filters">
                    Try a different search, or clear the filters.
                    <x-slot:action><x-app.button variant="secondary" :href="route('app.links.index')">Clear filters</x-app.button></x-slot:action>
                </x-app.empty-state>
            @else
                <x-app.empty-state icon="link" title="No links yet">
                    Paste a long URL and get a short one to share.
                    <x-slot:action><x-app.button :href="route('app.links.create')" arrow>Create your first link</x-app.button></x-slot:action>
                </x-app.empty-state>
            @endif
        </x-app.card>
    @endforelse

    {{ $links->links('components.app.pagination') }}
</div>
@endsection
