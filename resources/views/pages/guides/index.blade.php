@extends('layouts.public')

@section('title', 'Guides to short links, QR codes and click tracking')
@section('description', 'Practical guides: use your own domain for short links, track link clicks, make a QR code you can change later, and choose the preview a link shows.')

@section('content')
<div class="shell">
    <x-public.page-header eyebrow="Guides" title="Get more out of your short links"
        lead="Each guide covers one job from start to finish. For quick answers about your account, see the help page.">
        <a href="{{ route('help') }}" class="btn btn-light">Go to help</a>
    </x-public.page-header>

    <section class="panel grid gap-5 md:grid-cols-2" aria-label="All guides">
        @foreach (\App\Support\PublicPages::guides() as $route => [$name, $text])
            <a href="{{ route($route) }}" class="glass glass-link flex flex-col p-6">
                <h2 class="h-card">{{ $name }}</h2>
                <p class="mt-2 leading-relaxed">{{ $text }}</p>
                <x-ui.icon name="arrow_outward" class="mt-auto self-end pt-3 text-xl! text-ink" />
            </a>
        @endforeach
    </section>
</div>
@endsection
