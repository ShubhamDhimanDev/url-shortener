@extends('layouts.auth')

@section('title', 'Set new password')

@section('content')
    <h1 class="h-section">Set a new password</h1>
    <p class="mt-2 mb-7">You will use it the next time you sign in.</p>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}" />

        <x-ui.field name="email" type="email" label="Email address" :value="$email" required autocomplete="email" />

        <x-ui.field name="password" type="password" label="New password" hint="At least 8 characters." required autofocus autocomplete="new-password" />

        <x-ui.field name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />

        <button type="submit" class="btn btn-dark w-full">Save new password</button>
    </form>
@endsection

@section('footer')
    <a href="{{ route('login') }}" class="link">Back to sign in</a>
@endsection
