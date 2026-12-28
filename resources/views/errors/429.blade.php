@extends('layouts.auth')

@section('title', 'Too many attempts')

@section('content')
    <h1 class="h-section">Too many attempts</h1>
    <p class="mt-2 mb-7">Wait a minute, then try again.</p>

    <a href="{{ route('home') }}" class="btn btn-dark w-full">Go to the home page</a>
@endsection
