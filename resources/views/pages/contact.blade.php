@extends('layouts.public')

@php $email = config('site.contact_email'); @endphp

@section('title', 'Contact us or report a link')
@section('description', 'Ask a question, get help with your account, or report a harmful short link.')

@section('content')
<div class="shell">
    <x-public.page-header eyebrow="Contact" title="Write to us"
        lead="Ask about the product, get help with your account, or report a harmful link." />

    <section class="panel grid gap-10 lg:grid-cols-[1fr_1.5fr] lg:gap-16">
        <div>
            <h2 class="h-section">Prefer email?</h2>
            <p class="mt-4 leading-relaxed">Write to <a class="link" href="mailto:{{ $email }}">{{ $email }}</a>.</p>

            <h2 class="h-section mt-10">Reporting a link</h2>
            <p class="mt-4 leading-relaxed">Paste the full short link and tell us what happened when you opened it. Please do not open it again.</p>

            <h2 class="h-section mt-10">Looking for a guide?</h2>
            <p class="mt-4 leading-relaxed">The <a class="link" href="{{ route('help') }}">help page</a> covers links, domains, analytics and teams.</p>
        </div>

        <form method="POST" action="{{ route('contact.send') }}" class="glass grid gap-5 p-6 sm:p-8"
              x-data="{ topic: @js(old('topic', $selectedTopic)) }">
            @csrf

            @if (session('success'))
                <p class="alert alert-success" role="status">{{ session('success') }}</p>
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.field name="name" label="Your name" :value="auth()->user()?->name" autocomplete="name" maxlength="100" required />
                <x-ui.field name="email" type="email" label="Your email" :value="auth()->user()?->email" autocomplete="email" required />
            </div>

            <div>
                <label for="topic" class="field-label">Topic</label>
                <select id="topic" name="topic" class="field" x-model="topic" required
                        @error('topic') aria-invalid="true" aria-describedby="topic-error" @enderror>
                    @foreach ($topics as $value => $label)
                        <option value="{{ $value }}" @selected(old('topic', $selectedTopic) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('topic')
                    <p id="topic-error" class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div x-show="topic === 'abuse'">
                <x-ui.field name="link" label="Short link (when you report one)" placeholder="{{ config('app.url') }}/example" maxlength="2048" />
            </div>

            <x-ui.field name="message" type="textarea" label="Message" rows="6" maxlength="5000" required />

            {{-- Hidden from people. Bots that fill in every field give themselves away. --}}
            <div class="hidden" aria-hidden="true">
                <label for="website">Leave this empty</label>
                <input id="website" name="website" type="text" tabindex="-1" autocomplete="off" />
            </div>

            <div>
                <button type="submit" class="btn btn-dark">Send message <x-ui.icon name="send" /></button>
                <p class="field-hint">We use your details only to deal with your message. See the <a class="link" href="{{ route('privacy') }}">privacy policy</a>.</p>
            </div>
        </form>
    </section>
</div>
@endsection
