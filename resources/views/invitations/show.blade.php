@extends('layouts.auth')

@section('title', 'Team invitation')

@section('content')
    <h1 class="h-section break-words">Join {{ $invitation->team->name }}</h1>
    <p class="mt-2 mb-7">
        You are invited to this team as {{ $invitation->role === 'admin' ? 'an admin' : 'a member' }}.
        The invitation is for <strong class="font-medium wrap-anywhere text-ink">{{ $invitation->email }}</strong>.
    </p>

    @if (! $user)
        @if ($hasAccount)
            <a href="{{ route('login') }}" class="btn btn-dark w-full">Sign in to join</a>
        @else
            <a href="{{ route('register', ['email' => $invitation->email]) }}" class="btn btn-dark w-full">Create an account to join</a>
        @endif
    @elseif ($invitation->isFor($user))
        <form method="POST" action="{{ route('invitations.accept', $token) }}">
            @csrf
            <button type="submit" class="btn btn-dark w-full">Join the team</button>
        </form>
    @else
        <p class="alert alert-danger mb-5">
            <span class="min-w-0 wrap-anywhere">You are signed in as {{ $user->email }}. Sign out, then open the link in the email again.</span>
        </p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-light w-full">Sign out</button>
        </form>
    @endif
@endsection
