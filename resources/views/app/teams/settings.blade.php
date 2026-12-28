@extends('layouts.app')
@section('title', 'Team settings: ' . $team->name)
@section('page-title', 'Team settings')

@section('content')
<div class="max-w-3xl space-y-5">
    <x-app.card title="Team details">
        <form method="POST" action="{{ route('app.teams.update', $team->ulid) }}" class="space-y-4">
            @csrf @method('PUT')
            <x-app.field label="Team name" name="name" required>
                <input type="text" name="name" id="name" value="{{ old('name', $team->name) }}" required class="field">
            </x-app.field>
            <x-app.field label="Description" name="description">
                <textarea name="description" id="description" rows="3" class="field">{{ old('description', $team->description) }}</textarea>
            </x-app.field>
            <div class="flex justify-end"><x-app.button type="submit">Save changes</x-app.button></div>
        </form>
    </x-app.card>

    <x-app.card id="invite" title="Invite someone" icon="person_add">
        <form method="POST" action="{{ route('app.teams.invite', $team->ulid) }}" class="grid items-start gap-4 sm:grid-cols-[1fr_9rem]">
            @csrf
            <x-app.field label="Email address" name="email" required>
                <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="name@example.com" required class="field">
            </x-app.field>
            <x-app.field label="Role" name="role">
                <select name="role" id="role" class="field">
                    <option value="member">Member</option>
                    <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                </select>
            </x-app.field>
            <div class="flex justify-end sm:col-span-2"><x-app.button type="submit" arrow>Send invite</x-app.button></div>
        </form>
    </x-app.card>

    <x-app.card title="Members">
        <div class="divide-y divide-line">
            @foreach($members as $member)
                <x-app.member-row :member="$member">
                    @if($member->role !== 'owner')
                        <form method="POST" action="{{ route('app.teams.members.remove', [$team->ulid, $member->id]) }}"
                              onsubmit="return confirm({{ Js::from('Remove ' . $member->user->name . ' from the team?') }})">
                            @csrf @method('DELETE')
                            <x-app.icon-button type="submit" icon="person_remove" :label="'Remove ' . $member->user->name" danger />
                        </form>
                    @endif
                </x-app.member-row>
            @endforeach
        </div>
    </x-app.card>
</div>
@endsection
