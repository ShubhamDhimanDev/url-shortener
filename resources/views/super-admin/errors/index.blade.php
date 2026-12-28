@extends('layouts.super-admin')
@section('title', 'Errors')
@section('page-title', 'Errors')

@section('content')
<div class="space-y-4">

    {{-- Filters --}}
    <form method="GET" class="glass-card rounded-xl p-4 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-48">
            <label for="search" class="block text-xs text-slate-400 mb-1">Search</label>
            <input type="text" name="search" id="search" value="{{ request('search') }}"
                   placeholder="Message, file or page"
                   class="w-full bg-black/30 border border-border-dark rounded-lg px-3 py-2 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-primary" />
        </div>
        <div class="flex-1 sm:flex-none min-w-36">
            <label for="status" class="block text-xs text-slate-400 mb-1">Status</label>
            <select name="status" id="status" class="w-full bg-black/30 border border-border-dark rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-primary">
                @foreach (\App\Models\ErrorReport::STATUSES + ['all' => 'All'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary/90 text-white text-sm rounded-lg">Filter</button>
            <a href="{{ route('super-admin.errors.index') }}" class="px-4 py-2 bg-white/5 hover:bg-white/10 text-sm rounded-lg">Reset</a>
        </div>
    </form>

    {{-- Table --}}
    <div class="glass-card rounded-xl overflow-x-auto">
        <table class="sa-table w-full text-sm">
            <thead class="border-b border-border-dark">
                <tr class="text-xs text-slate-400 uppercase tracking-wider">
                    <th class="text-left px-5 py-3">Error</th>
                    <th class="text-left px-5 py-3">Where</th>
                    <th class="text-left px-5 py-3">Times</th>
                    <th class="text-left px-5 py-3">Last</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                @forelse ($errorReports as $error)
                    <tr class="hover:bg-white/5 transition-colors">
                        <td class="px-5 py-3 align-top">
                            <a href="{{ route('super-admin.errors.show', $error) }}" class="font-medium hover:text-primary transition-colors [overflow-wrap:anywhere]">{{ Str::limit(Str::before($error->message, "\n") ?: $error->shortType(), 160) }}</a>
                            <p class="text-xs text-slate-500 mt-1 [overflow-wrap:anywhere]">{{ $error->shortType() }}{{ $error->location ? " in {$error->location}" : '' }}</p>
                            @if ($error->solved_at)
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs bg-emerald-500/10 text-emerald-400">Solved</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 align-top text-slate-400 [overflow-wrap:anywhere]" data-label="Where">{{ $error->happened_in }}</td>
                        <td class="px-5 py-3 align-top" data-label="Times">{{ number_format($error->times) }}</td>
                        <td class="px-5 py-3 align-top text-slate-500 whitespace-nowrap" data-label="Last">{{ $error->last_seen_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-12 text-center text-slate-400">{{ $status === 'open' && ! request('search') ? 'No errors to solve.' : 'No errors found.' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($errorReports->hasPages())
            <div class="px-5 py-4 border-t border-border-dark">{{ $errorReports->links() }}</div>
        @endif
    </div>

    <p class="text-xs text-slate-500">Errors are deleted {{ \App\Models\ErrorReport::KEEP_DAYS }} days after they last happened. What visitors typed is not recorded, and passwords, keys, email and IP addresses are taken out of messages.</p>
</div>
@endsection
