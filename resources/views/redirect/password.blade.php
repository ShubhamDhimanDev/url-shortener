@extends('layouts.auth')

@section('title', 'Password needed')

@section('content')
    <h1 class="h-section">This link needs a password</h1>
    <p class="mt-2 mb-7">If you do not have it, ask the person who sent you the link.</p>

    <form method="POST" action="{{ route('redirect.unlock', $link->short_code) }}" class="space-y-5">
        @csrf

        <x-ui.field name="password" type="password" label="Password" required autofocus autocomplete="off" />

        <button type="submit" class="btn btn-dark w-full">Open link</button>
    </form>
@endsection
