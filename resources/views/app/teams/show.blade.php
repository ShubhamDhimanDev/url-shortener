@extends('layouts.app')
@section('title', $team->name)
@section('page-title', 'Team')

@section('content')
<div class="space-y-5">
    <section class="glass flex flex-wrap items-center gap-4 p-5 sm:p-6">
        <x-app.team-avatar :team="$team" class="!size-14" />
        <div class="min-w-0 flex-1 basis-48">
            <h2 class="h-card wrap-anywhere !text-lg">{{ $team->name }}</h2>
            @if($team->description)<p class="text-sm wrap-anywhere text-muted">{{ $team->description }}</p>@endif
        </div>
        @can('update', $team)
            <x-app.button variant="secondary" icon="settings" :href="route('app.teams.settings', $team->ulid)">Settings</x-app.button>
        @endcan
    </section>

    <x-app.card :title="$members->count() . ' ' . Str::plural('member', $members->count())">
        @can('update', $team)
            <x-slot:actions><x-app.button variant="secondary" size="sm" :href="route('app.teams.settings', $team->ulid) . '#invite'" arrow>Invite</x-app.button></x-slot:actions>
        @endcan
        <div class="divide-y divide-line">
            @foreach($members as $member)
                <x-app.member-row :member="$member" />
            @endforeach
        </div>
    </x-app.card>
</div>
@endsection
