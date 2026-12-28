@extends('layouts.auth')

@section('title', 'Forgot password')

@section('content')
    <h1 class="h-section">Reset your password</h1>
    <p class="mt-2 mb-7">Enter the email address of your account and we will send you a link to set a new password.</p>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <x-ui.field name="email" type="email" label="Email address" required autofocus autocomplete="email" />

        <button type="submit" class="btn btn-dark w-full">Send reset link</button>
    </form>
@endsection

@section('footer')
    <a href="{{ route('login') }}" class="link">Back to sign in</a>
@endsection
