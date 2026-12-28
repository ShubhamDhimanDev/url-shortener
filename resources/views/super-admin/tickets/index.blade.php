@extends('layouts.super-admin')
@section('title', 'Tickets')
@section('page-title', 'Support tickets')

@section('content')
<div class="space-y-4">

    {{-- Filters --}}
    <form method="GET" class="glass-card rounded-xl p-4 flex flex-wrap gap-3 items-end">
        <div class="flex-1 sm:flex-none min-w-48">
            <label for="status" class="block text-xs text-slate-400 mb-1">Status</label>
            <select name="status" id="status" class="w-full bg-black/30 border border-border-dark rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-primary">
                <option value="">All</option>
                @foreach (['open' => 'Needs an answer', 'answered' => 'Answered', 'closed' => 'Closed'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary/90 text-white text-sm rounded-lg">Filter</button>
            <a href="{{ route('super-admin.tickets.index') }}" class="px-4 py-2 bg-white/5 hover:bg-white/10 text-sm rounded-lg">Reset</a>
        </div>
    </form>

    {{-- Table --}}
    <div class="glass-card rounded-xl overflow-x-auto">
        <table class="sa-table w-full text-sm">
            <thead class="border-b border-border-dark">
                <tr class="text-xs text-slate-400 uppercase tracking-wider">
                    <th class="text-left px-5 py-3">Ticket</th>
                    <th class="text-left px-5 py-3">Customer</th>
                    <th class="text-left px-5 py-3">Status</th>
                    <th class="text-left px-5 py-3">Updated</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                @forelse ($tickets as $ticket)
                    <tr class="hover:bg-white/5 transition-colors">
                        <td class="px-5 py-3 max-w-md">
                            <a href="{{ route('super-admin.tickets.show', $ticket) }}" class="font-medium break-words hover:text-primary transition-colors">{{ $ticket->subject }}</a>
                            <p class="text-xs text-slate-500 break-all">{{ $ticket->address() ?? \App\Models\SupportTicket::TOPICS[$ticket->topic] }}</p>
                        </td>
                        <td data-label="Customer" class="px-5 py-3 text-slate-400">{{ $ticket->user?->email ?? 'Deleted account' }}</td>
                        <td data-label="Status" class="px-5 py-3"><x-sa-ticket-status :ticket="$ticket" /></td>
                        <td data-label="Updated" class="px-5 py-3 text-slate-500 whitespace-nowrap">{{ $ticket->updated_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-12 text-center text-slate-400">No tickets found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($tickets->hasPages())
            <div class="px-5 py-4 border-t border-border-dark">{{ $tickets->links() }}</div>
        @endif
    </div>
</div>
@endsection
