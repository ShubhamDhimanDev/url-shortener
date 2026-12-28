@extends('layouts.auth')

@section('title', 'Sign in')
@section('description', 'Sign in to ' . config('app.name') . ' to manage your short links and see their clicks.')
@section('canonical', \App\Support\PublicPages::url('login'))

@section('content')
    <h1 class="h-section">Sign in</h1>
    <p class="mt-2 mb-7">Use the email address and password of your account.</p>

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <x-ui.field name="email" type="email" label="Email address" required autocomplete="email" autofocus />

        <x-ui.field name="password" type="password" label="Password" required autocomplete="current-password">
            <x-slot:action>
                <a href="{{ route('password.request') }}" class="link -my-2 py-2 text-sm">Forgot password?</a>
            </x-slot:action>
        </x-ui.field>

        {{-- LoginRequest checks for a boolean, so the value has to be 1 and not the browser's default "on". --}}
        <label class="flex w-fit items-center gap-2.5 text-sm">
            <input type="checkbox" name="remember" value="1" class="check" @checked(old('remember')) />
            Keep me signed in
        </label>

        <button type="submit" class="btn btn-dark w-full">Sign in</button>
    </form>
@endsection

@section('footer')
    No account yet?
    <a href="{{ route('register') }}" class="link">Create one</a>
@endsection
