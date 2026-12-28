@extends('layouts.public')

@section('title', 'Link blocked')

@section('content')
<div class="shell">
    <x-public.page-header eyebrow="Link blocked" title="We blocked this link to keep you safe"
        lead="It was marked as harmful, so it no longer opens. If you typed a password or card number after an earlier visit, change the password or call your bank.">
        <a href="{{ route('home') }}" class="btn btn-dark">Go to the home page</a>
    </x-public.page-header>
</div>
@endsection
