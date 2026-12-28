@extends('layouts.auth')

@section('title', 'No access')

@section('content')
    <h1 class="h-section">You do not have access to this page</h1>
    <p class="mt-2 mb-7">If you opened it from an email, the link may have expired. Otherwise, check that you are signed in with the right account.</p>

    <a href="{{ route('home') }}" class="btn btn-dark w-full">Go to the home page</a>
@endsection
