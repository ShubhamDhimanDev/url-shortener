@extends('layouts.super-admin')
@section('title', $ticket->subject)
@section('page-title', 'Support ticket')

@section('header-actions')
    <a href="{{ route('super-admin.tickets.index') }}"
       class="inline-flex items-center gap-2 px-3 py-2 bg-white/5 hover:bg-white/10 text-sm rounded-lg transition-colors">← Back</a>
@endsection

@section('content')
@php
    $websiteBlocked = $ticket->isWebsiteBlocked();
    $input = 'w-full bg-black/30 border border-border-dark rounded-lg px-3 py-2 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-primary';
@endphp
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- Details and the block --}}
    <div class="space-y-4">
        <div class="glass-card rounded-xl p-5">
            <h3 class="font-semibold break-words mb-3">{{ $ticket->subject }}</h3>
            <dl class="text-sm divide-y divide-border-dark">
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-400">Status</dt>
                    <dd><x-sa-ticket-status :ticket="$ticket" /></dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-400">Topic</dt>
                    <dd class="text-right">{{ \App\Models\SupportTicket::TOPICS[$ticket->topic] }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-400">Customer</dt>
                    <dd class="text-right break-all">
                        @if ($ticket->user)
                            <a href="{{ route('super-admin.users.show', $ticket->user) }}" class="text-primary hover:underline">{{ $ticket->user->email }}</a>
                        @else
                            Deleted account
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-400">Sent</dt>
                    <dd>{{ $ticket->created_at->format('d M Y, H:i') }}</dd>
                </div>
            </dl>
        </div>

        @if ($ticket->address())
            <div class="glass-card rounded-xl p-5 space-y-3 text-sm">
                <h4 class="font-semibold">Address to check</h4>
                <div>
                    @if ($ticket->link)
                        <p class="break-all">{{ $ticket->link->short_url }}</p>
                    @endif
                    {{-- Plain text on purpose: the destination may be harmful. --}}
                    <p class="text-slate-400 break-all">{{ $ticket->address() }}</p>
                </div>

                @if ($ticket->isBlocked())
                    <p class="text-xs text-slate-400">
                        @if ($websiteBlocked)
                            This website is blocked. Allowing it opens every link to it, for all customers. You can undo that on the <a href="{{ route('super-admin.links.index') }}" class="text-primary hover:underline">Links</a> page.
                        @else
                            Only this link is blocked. Allowing it changes nothing for other links.
                        @endif
                    </p>
                    <form method="POST" action="{{ route('super-admin.tickets.allow', $ticket) }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="address" value="{{ $ticket->address() }}" />
                        <div>
                            <label for="allow-message" class="block text-xs text-slate-400 mb-1">Message to the customer (optional)</label>
                            <textarea name="message" id="allow-message" rows="2" maxlength="5000" placeholder="Leave empty to say that the block is removed." class="{{ $input }}"></textarea>
                        </div>
                        <button type="submit" class="w-full px-3 py-2 text-sm rounded-lg bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500/20 transition-colors">
                            {{ $websiteBlocked ? 'Allow this website' : 'Unblock this link' }} and close
                        </button>
                    </form>
                @else
                    <p class="text-xs text-emerald-400">This is not blocked.</p>
                @endif
            </div>
        @endif
    </div>

    {{-- Conversation --}}
    <div class="lg:col-span-2 space-y-4">
        @foreach ($ticket->messages as $message)
            <div class="glass-card rounded-xl p-5 {{ $message->is_staff ? 'lg:ml-12' : 'lg:mr-12' }}">
                <p class="text-xs text-slate-400">
                    <span class="font-semibold {{ $message->is_staff ? 'text-primary' : 'text-slate-200' }}">{{ $message->user?->name ?? 'Deleted account' }}</span>{{ $message->is_staff ? ' (support)' : '' }},
                    {{ $message->created_at->format('d M Y, H:i') }}
                </p>
                <p class="mt-2 text-sm whitespace-pre-line break-words">{{ $message->body }}</p>
            </div>
        @endforeach

        <form method="POST" action="{{ route('super-admin.tickets.reply', $ticket) }}" class="glass-card rounded-xl p-5 space-y-3">
            @csrf
            <label for="message" class="block text-sm font-semibold">Reply</label>
            <textarea name="message" id="message" rows="5" maxlength="5000" class="{{ $input }}">{{ old('message') }}</textarea>
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary/90 text-white text-sm rounded-lg">Send reply</button>
                @if ($ticket->status !== 'closed')
                    <button type="submit" name="close" value="1" class="px-4 py-2 bg-white/5 hover:bg-white/10 text-sm rounded-lg">Close ticket</button>
                    <span class="text-xs text-slate-500">Closing also sends your reply, if you wrote one.</span>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection
