@extends('layouts.auth')

@section('title', 'Invitation not available')

@section('content')
    <h1 class="h-section">This invitation no longer works</h1>
    <p class="mt-2 mb-7">
        It was already used, was cancelled, or is older than {{ \App\Models\TeamInvitation::VALID_HOURS }} hours.
        Ask the person who invited you to send a new one.
    </p>

    <a href="{{ auth()->check() ? route('app.teams.index') : route('home') }}" class="btn btn-light w-full">
        {{ auth()->check() ? 'Go to your teams' : 'Go to the home page' }}
    </a>
@endsection
