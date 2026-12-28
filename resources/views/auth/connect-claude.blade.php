@extends('layouts.auth')

@section('title', 'Connect Claude')

@php
    $returnsTo = parse_url($request->query('redirect_uri', $client->redirect_uris[0] ?? ''), PHP_URL_HOST);
@endphp

@section('content')
    <h1 class="h-section">Connect {{ $client->name }}?</h1>
    <p class="mt-2">It will be able to do almost everything you can do in the super admin panel: read and change accounts, links, tickets, plans, billing records and settings.</p>

    <dl class="mt-6 space-y-3 text-sm">
        <div>
            <dt>Signed in as</dt>
            <dd class="font-semibold break-all">{{ $user->email }}</dd>
        </div>
        <div>
            <dt>Access goes to</dt>
            <dd class="font-semibold break-all">{{ $returnsTo }}</dd>
        </div>
    </dl>

    <p class="alert alert-warning mt-6 mb-6">
        Only continue if you just pressed Connect in your own Claude. If someone sent you this page, press Cancel.
        @if (in_array($returnsTo, ['localhost', '127.0.0.1'], true))
            Access goes to a program on this computer, so make sure that you started it.
        @endif
    </p>

    <div class="grid grid-cols-2 gap-3">
        <form method="POST" action="{{ route('passport.authorizations.deny') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="auth_token" value="{{ $authToken }}" />
            <button type="submit" class="btn btn-light w-full">Cancel</button>
        </form>
        <form method="POST" action="{{ route('passport.authorizations.approve') }}">
            @csrf
            <input type="hidden" name="auth_token" value="{{ $authToken }}" />
            <button type="submit" class="btn btn-dark w-full">Connect</button>
        </form>
    </div>
@endsection
