@extends('layouts.app')
@section('title', 'New ticket')
@section('page-title', 'New ticket')

@section('content')
@php $selected = old('topic', $url ? 'blocked' : 'question'); @endphp
<x-app.card title="How can we help?" icon="support_agent" class="max-w-3xl">
    <form method="POST" action="{{ route('app.support.store') }}" class="space-y-5" x-data="{ topic: @js($selected) }">
        @csrf
        <x-app.field label="Topic" name="topic" required>
            <select name="topic" id="topic" class="field" x-model="topic" required>
                @foreach($topics as $value => $label)
                    <option value="{{ $value }}" @selected($selected === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </x-app.field>

        <x-app.field label="Blocked short link or website" name="url" hint="Paste your short link, or the website you want to link to." x-show="topic === 'blocked'">
            <input type="text" inputmode="url" name="url" id="url" value="{{ old('url', $url) }}" maxlength="2048" placeholder="https://shop.example" autocapitalize="none" spellcheck="false" class="field" x-bind:required="topic === 'blocked'">
        </x-app.field>

        <x-app.field label="Subject" name="subject" required>
            <input type="text" name="subject" id="subject" value="{{ old('subject', $url ? 'Please check a blocked address' : '') }}" maxlength="150" required class="field">
        </x-app.field>

        <x-app.field label="Message" name="message" required>
            <textarea name="message" id="message" rows="6" maxlength="5000" required class="field" x-bind:placeholder="topic === 'blocked' ? 'What is the website for, and why is it safe?' : ''">{{ old('message') }}</textarea>
        </x-app.field>

        <div class="flex justify-end gap-3">
            <x-app.button variant="secondary" :href="route('app.support.index')">Cancel</x-app.button>
            <x-app.button type="submit" icon="send">Send ticket</x-app.button>
        </div>
    </form>
</x-app.card>
@endsection
