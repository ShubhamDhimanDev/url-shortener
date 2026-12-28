@extends('layouts.auth')

@section('title', 'Verify your email')

@section('content')
    <h1 class="h-section">Verify your email</h1>
    <p class="mt-2 mb-7">
        We sent a link to <strong class="font-semibold break-words text-ink">{{ auth()->user()->email }}</strong>.
        Open it to start using your account. If it has not arrived, look in your spam folder.
    </p>

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn btn-dark w-full">Send the email again</button>
    </form>

    <details class="mt-3 text-sm" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer py-2 font-medium text-ink">Is the address wrong?</summary>
        <form method="POST" action="{{ route('verification.change-email') }}" class="mt-2 space-y-4">
            @csrf
            @method('PUT')
            <x-ui.field name="email" type="email" label="Correct email address" :value="auth()->user()->email" required autocomplete="email" />
            <button type="submit" class="btn btn-light w-full">Save and send the link</button>
        </form>
    </details>

    <form method="POST" action="{{ route('logout') }}" class="mt-5">
        @csrf
        <button type="submit" class="btn btn-light w-full">Sign out</button>
    </form>
@endsection
