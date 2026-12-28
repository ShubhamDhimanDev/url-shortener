@extends('layouts.super-admin')
@section('title', 'Activity')
@section('page-title', 'Activity')

@php
    use App\Models\ActivityLog;

    // The profile accepts any text as a time zone.
    $timezone = in_array(auth()->user()->timezone, timezone_identifiers_list(), true) ? auth()->user()->timezone : config('app.timezone');
@endphp

@section('content')
<div class="space-y-4">

    {{-- Filters --}}
    <form method="GET" class="glass-card rounded-xl p-4 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-48">
            <label for="search" class="block text-xs text-slate-400 mb-1">Search</label>
            <input type="text" name="search" id="search" value="{{ request('search') }}"
                   placeholder="Email, short link or other text"
                   class="w-full bg-black/30 border border-border-dark rounded-lg px-3 py-2 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-primary" />
        </div>
        @foreach (['by' => ['Who', ActivityLog::ACTORS], 'area' => ['About', ActivityLog::AREAS]] as $name => [$label, $options])
            <div class="flex-1 sm:flex-none min-w-36">
                <label for="{{ $name }}" class="block text-xs text-slate-400 mb-1">{{ $label }}</label>
                <select name="{{ $name }}" id="{{ $name }}" class="w-full bg-black/30 border border-border-dark rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-primary">
                    <option value="">All</option>
                    @foreach ($options as $value => $option)
                        <option value="{{ $value }}" @selected(request($name) === $value)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary/90 text-white text-sm rounded-lg">Filter</button>
            <a href="{{ route('super-admin.activity.index') }}" class="px-4 py-2 bg-white/5 hover:bg-white/10 text-sm rounded-lg">Reset</a>
        </div>
    </form>

    {{-- Table --}}
    <div class="glass-card rounded-xl overflow-x-auto">
        <table class="sa-table w-full text-sm">
            <thead class="border-b border-border-dark">
                <tr class="text-xs text-slate-400 uppercase tracking-wider">
                    <th class="text-left px-5 py-3">What</th>
                    <th class="text-left px-5 py-3">Who</th>
                    <th class="text-left px-5 py-3">When</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                @forelse ($entries as $entry)
                    <tr class="hover:bg-white/5 transition-colors">
                        <td class="px-5 py-3 align-top">
                            <p class="font-medium break-words [overflow-wrap:anywhere]">
                                @if ($entry->subjectUrl())
                                    <a href="{{ $entry->subjectUrl() }}" class="hover:text-primary transition-colors">{{ $entry->description }}</a>
                                @else
                                    {{ $entry->description }}
                                @endif
                            </p>
                            {{-- Plain text on purpose: a destination may be harmful. --}}
                            @foreach ($entry->changeLines() as $line)
                                <p class="text-xs text-slate-500 mt-1 break-words [overflow-wrap:anywhere]">{{ $line }}</p>
                            @endforeach
                            @if ($entry->isByClaude())
                                <p class="text-xs text-slate-500 break-all font-mono mt-1">{{ json_encode($entry->properties, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-3 align-top text-slate-400" data-label="Who">
                            <div class="min-w-0">
                                <p class="break-all">{{ $entry->actorName() }}</p>
                                @if ($entry->isByClaude())
                                    <p class="text-xs text-slate-500">through Claude</p>
                                @elseif ($customer = $entry->properties['signed_in_as'] ?? null)
                                    <p class="text-xs text-amber-400 break-all">signed in as {{ $customer }}</p>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-3 align-top text-slate-500 whitespace-nowrap" data-label="When">{{ $entry->created_at->timezone($timezone)->format('d M Y, H:i T') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-5 py-12 text-center text-slate-400">No activity found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($entries->hasPages())
            <div class="px-5 py-4 border-t border-border-dark">{{ $entries->links() }}</div>
        @endif
    </div>

    <p class="text-xs text-slate-500">Entries are deleted after {{ ActivityLog::KEEP_DAYS }} days. Passwords and keys are never recorded.</p>
</div>
@endsection
