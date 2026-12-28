@extends('layouts.auth')

@section('title', 'Verify your email')

@section('content')
    <h1 class="h-section">Verify your email</h1>
    <p class="mt-2 mb-7">
        We sent a link to <strong class="font-semibold break-words text-ink">{{ auth()->user()->email }}</strong>.
        Open it to finish setting up your account.
    </p>

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn btn-dark w-full">Send the email again</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button type="submit" class="btn btn-light w-full">Sign out</button>
    </form>
@endsection
