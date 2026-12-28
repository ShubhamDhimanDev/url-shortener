@extends('layouts.auth')

@section('title', 'Page expired')

@section('content')
    <h1 class="h-section">This page was open for too long</h1>
    <p class="mt-2 mb-7">Nothing was saved. Go back, reload the page and try again.</p>

    <a href="{{ route('home') }}" class="btn btn-dark w-full">Go to the home page</a>
@endsection
