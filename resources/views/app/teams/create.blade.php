@extends('layouts.app')
@section('title', 'Create a team')
@section('page-title', 'Create a team')

@section('content')
<div class="max-w-xl">
    <x-app.card>
        <form method="POST" action="{{ route('app.teams.store') }}" class="space-y-5">
            @csrf
            <x-app.field label="Team name" name="name" required>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required class="field">
            </x-app.field>
            <x-app.field label="Description" name="description">
                <textarea name="description" id="description" rows="3" placeholder="What is this team for?" class="field">{{ old('description') }}</textarea>
            </x-app.field>
            <div class="flex justify-end gap-3">
                <x-app.button variant="secondary" :href="route('app.teams.index')">Cancel</x-app.button>
                <x-app.button type="submit" arrow>Create team</x-app.button>
            </div>
        </form>
    </x-app.card>
</div>
@endsection
