@extends('layouts.auth')

@section('title', 'Create a free account')
@section('description', 'Create a free ' . config('app.name') . ' account to shorten links, pick your own slugs and see the clicks. No card needed.')
@section('canonical', \App\Support\PublicPages::url('register'))

@section('content')
    <h1 class="h-section">Create your account</h1>
    <p class="mt-2 mb-7">Shorten links, share them and see the clicks.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <x-ui.field name="name" label="Full name" required maxlength="100" autofocus autocomplete="name" />

        <x-ui.field name="email" type="email" label="Email address" :value="is_string(request('email')) ? request('email') : null" required autocomplete="email" />

        <x-ui.field name="password" type="password" label="Password" hint="At least 8 characters." required autocomplete="new-password" />

        <x-ui.field name="password_confirmation" type="password" label="Confirm password" required autocomplete="new-password" />

        <button type="submit" class="btn btn-dark w-full">Create account</button>

        <p class="text-center text-sm">
            By creating an account you agree to the
            <a href="{{ route('terms') }}" class="link">Terms of Service</a> and the
            <a href="{{ route('privacy') }}" class="link">Privacy Policy</a>.
        </p>
    </form>
@endsection

@section('footer')
    Already have an account?
    <a href="{{ route('login') }}" class="link">Sign in</a>
@endsection
