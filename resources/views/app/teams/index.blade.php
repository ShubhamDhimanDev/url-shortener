@extends('layouts.app')
@section('title', 'Teams')
@section('page-title', 'Teams')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">Share links with the people you work with.</p>
        @if($ownedTeams->isNotEmpty() || $memberTeams->isNotEmpty())
            <x-app.button variant="secondary" icon="add" :href="route('app.teams.create')">{{ $ownedTeams->isEmpty() ? 'Upgrade to a team' : 'New team' }}</x-app.button>
        @endif
    </div>

    @if($ownedTeams->isNotEmpty())
        <section>
            <h2 class="eyebrow mb-3">Teams you own</h2>
            <div class="grid gap-5 md:grid-cols-2">
                @foreach($ownedTeams as $team)
                    <x-app.team-card :team="$team" :meta="$team->members_count . ' ' . Str::plural('member', $team->members_count)">
                        <x-app.icon-button icon="settings" label="Team settings" :href="route('app.teams.settings', $team->ulid)" />
                    </x-app.team-card>
                @endforeach
            </div>
        </section>
    @endif

    @if($memberTeams->isNotEmpty())
        <section>
            <h2 class="eyebrow mb-3">Teams you're in</h2>
            <div class="grid gap-5 md:grid-cols-2">
                @foreach($memberTeams as $membership)
                    <x-app.team-card :team="$membership->team" :meta="'Owned by ' . $membership->team->owner->name . '. Your role: ' . $membership->role">
                        <form method="POST" action="{{ route('app.teams.leave', $membership->team->ulid) }}"
                              onsubmit="return confirm({{ Js::from('Leave ' . $membership->team->name . '?') }})">
                            @csrf @method('DELETE')
                            <x-app.icon-button type="submit" icon="logout" label="Leave team" danger />
                        </form>
                    </x-app.team-card>
                @endforeach
            </div>
        </section>
    @endif

    @if($ownedTeams->isEmpty() && $memberTeams->isEmpty())
        <x-app.card>
            <x-app.empty-state icon="groups" title="You have an individual account">
                Upgrade to a team to invite people and manage links together. You can bring your links along.
                <x-slot:action><x-app.button :href="route('app.teams.create')" arrow>Upgrade to a team</x-app.button></x-slot:action>
            </x-app.empty-state>
        </x-app.card>
    @endif
</div>
@endsection
