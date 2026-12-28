@extends('layouts.public')

@section('title', 'Link no longer available')

@section('content')
<div class="shell">
    <x-public.page-header eyebrow="Link unavailable" title="This link is no longer available"
        lead="Its owner paused it, or it reached its expiry date. Ask the person who shared it for a new link.">
        <a href="{{ route('home') }}" class="btn btn-dark">Go to the home page</a>
    </x-public.page-header>
</div>
@endsection
