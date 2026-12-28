@extends('layouts.app')
@section('title', $ticket->subject)
@section('page-title', 'Support ticket')

@section('content')
<div class="max-w-3xl space-y-5">
    <x-app.card>
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="h-card min-w-0 break-words !text-lg">{{ $ticket->subject }}</h2>
            <x-app.ticket-status :ticket="$ticket" />
        </div>
        <p class="mt-1 text-sm text-muted">{{ \App\Models\SupportTicket::TOPICS[$ticket->topic] }}, sent {{ $ticket->created_at->diffForHumans() }}</p>

        @if($ticket->address())
            <div class="mt-4 flex flex-wrap items-center gap-3 rounded-2xl border border-white bg-white/50 px-4 py-3 text-sm">
                <div class="min-w-0 flex-1 basis-56">
                    @if($ticket->link)
                        <a href="{{ route('app.links.show', $ticket->link->ulid) }}" class="link break-all">{{ $ticket->link->short_url }}</a>
                    @endif
                    <p class="break-all text-muted">{{ $ticket->address() }}</p>
                </div>
                @if($ticket->isBlocked())
                    <x-app.badge tone="red" icon="block">Blocked</x-app.badge>
                @else
                    <x-app.badge tone="green" icon="check">Not blocked</x-app.badge>
                @endif
            </div>
        @endif
    </x-app.card>

    @foreach($ticket->messages as $message)
        <article @class(['glass p-5', 'sm:mr-12' => $message->is_staff, 'sm:ml-12' => ! $message->is_staff])>
            <p class="text-xs text-muted"><strong class="font-semibold text-ink">{{ $message->is_staff ? config('app.name') . ' support' : 'You' }}</strong>, {{ $message->created_at->diffForHumans() }}</p>
            <p class="mt-2 whitespace-pre-line break-words text-sm">{{ $message->body }}</p>
        </article>
    @endforeach

    <x-app.card>
        <form method="POST" action="{{ route('app.support.reply', $ticket) }}" class="space-y-4">
            @csrf
            <x-app.field label="Add a reply" name="message" :hint="$ticket->status === 'closed' ? 'This ticket is closed. A reply opens it again.' : null">
                <textarea name="message" id="message" rows="4" maxlength="5000" required class="field">{{ old('message') }}</textarea>
            </x-app.field>
            <div class="flex justify-end">
                <x-app.button type="submit" icon="send">Send reply</x-app.button>
            </div>
        </form>
    </x-app.card>
</div>
@endsection
