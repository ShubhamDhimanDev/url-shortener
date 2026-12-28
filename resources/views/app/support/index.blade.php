@extends('layouts.app')
@section('title', 'Support')
@section('page-title', 'Support')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">Ask us a question, or ask for a review of a link or website that is blocked by mistake.</p>
        <x-app.button variant="secondary" icon="add" :href="route('app.support.create')">New ticket</x-app.button>
    </div>

    @forelse($tickets as $ticket)
        <a href="{{ route('app.support.show', $ticket) }}" class="glass glass-link flex flex-wrap items-center gap-3 p-4 sm:p-5">
            <div class="min-w-0 flex-1 basis-56">
                <p class="break-words text-sm font-semibold text-ink">{{ $ticket->subject }}</p>
                <p class="mt-1 text-xs text-muted">{{ \App\Models\SupportTicket::TOPICS[$ticket->topic] }}, updated {{ $ticket->updated_at->diffForHumans() }}</p>
            </div>
            <x-app.ticket-status :ticket="$ticket" />
        </a>
    @empty
        <x-app.card>
            <x-app.empty-state icon="support_agent" title="No tickets yet">
                Send us a ticket and we will answer you here.
                <x-slot:action><x-app.button :href="route('app.support.create')" arrow>Create a ticket</x-app.button></x-slot:action>
            </x-app.empty-state>
        </x-app.card>
    @endforelse

    {{ $tickets->links('components.app.pagination') }}
</div>
@endsection
