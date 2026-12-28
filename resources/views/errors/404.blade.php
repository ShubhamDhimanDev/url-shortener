@extends('layouts.public')

@section('title', 'Page not found')

@section('content')
<div class="shell">
    <x-public.page-header eyebrow="Error 404" title="Page not found"
        lead="There is no page or short link at this address. Check the spelling, including capital letters. If someone sent you the link, it may have been deleted.">
        <a href="{{ route('home') }}" class="btn btn-dark">Go to the home page</a>
        <a href="{{ route('help') }}#problems" class="btn btn-light">Get help</a>
    </x-public.page-header>
</div>
@endsection
