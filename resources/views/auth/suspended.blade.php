@extends('layouts.auth')

@section('title', 'Account suspended')

@section('content')
    <h1 class="h-section">Your account is suspended</h1>
    <p class="mt-2 mb-7">
        You have been signed out and cannot sign in for now. If you think this is a mistake,
        @if (Route::has('contact'))
            <a href="{{ route('contact') }}" class="link">contact support</a>.
        @else
            contact support.
        @endif
    </p>

    <a href="{{ route('home') }}" class="btn btn-light w-full">Back to the home page</a>
@endsection
