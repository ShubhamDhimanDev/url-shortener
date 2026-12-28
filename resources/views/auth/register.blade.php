@extends('layouts.auth')

@section('title', 'Create a free account')
@section('description', 'Create a free ' . config('app.name') . ' account to shorten links, pick your own slugs and see the clicks. No card needed.')
@section('canonical', \App\Support\PublicPages::url('register'))

@php($accountType = old('account_type') === 'team' ? 'team' : 'individual')

@section('content')
    <h1 class="h-section">Create your account</h1>
    <p class="mt-2 mb-7">Shorten links, share them and see the clicks.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-5" x-data="{ accountType: @js($accountType) }">
        @csrf

        <fieldset>
            <legend class="field-label">Account type</legend>
            <div class="grid grid-cols-2 gap-1 rounded-full border border-line bg-white/50 p-1">
                @foreach (['individual' => ['Individual', 'person'], 'team' => ['Team', 'group']] as $value => [$label, $icon])
                    <label class="relative flex min-h-10 cursor-pointer items-center justify-center gap-2 rounded-full px-3 text-sm font-medium transition-colors hover:text-ink has-checked:bg-white has-checked:text-ink has-checked:shadow-(--shadow-pill) has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-accent">
                        <input type="radio" name="account_type" value="{{ $value }}" class="sr-only" x-model="accountType" @checked($accountType === $value) />
                        <x-ui.icon :name="$icon" class="text-xl!" />
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            @error('account_type')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </fieldset>

        <div x-show="accountType === 'team'" x-cloak>
            <x-ui.field name="team_name" label="Team name" maxlength="100" autocomplete="organization" x-bind:required="accountType === 'team'" />
        </div>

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
