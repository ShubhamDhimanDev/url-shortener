@extends('layouts.super-admin')
@section('title', 'Links')
@section('page-title', 'Links')

@section('content')
<div class="space-y-4">

    {{-- Filters --}}
    <form method="GET" class="glass-card rounded-xl p-4 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-48">
            <label for="search" class="block text-xs text-slate-400 mb-1">Search</label>
            <input type="text" name="search" id="search" value="{{ request('search') }}"
                   placeholder="Short link, destination or owner's email"
                   class="w-full bg-black/30 border border-border-dark rounded-lg px-3 py-2 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-primary" />
        </div>
        <div class="flex-1 sm:flex-none min-w-36">
            <label for="status" class="block text-xs text-slate-400 mb-1">Status</label>
            <select name="status" id="status" class="w-full bg-black/30 border border-border-dark rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-primary">
                <option value="">All</option>
                <option value="blocked" @selected(request('status') === 'blocked')>Marked as harmful</option>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary/90 text-white text-sm rounded-lg">Filter</button>
            <a href="{{ route('super-admin.links.index') }}" class="px-4 py-2 bg-white/5 hover:bg-white/10 text-sm rounded-lg">Reset</a>
        </div>
    </form>

    {{-- Table --}}
    <div class="glass-card rounded-xl overflow-x-auto">
        <table class="sa-table w-full text-sm">
            <thead class="border-b border-border-dark">
                <tr class="text-xs text-slate-400 uppercase tracking-wider">
                    <th class="text-left px-5 py-3">Link</th>
                    <th class="text-left px-5 py-3">Owner</th>
                    <th class="text-left px-5 py-3">Clicks</th>
                    <th class="text-left px-5 py-3">Status</th>
                    <th class="text-left px-5 py-3">Created</th>
                    <th class="text-right px-5 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                @forelse ($links as $link)
                    <tr class="hover:bg-white/5 transition-colors">
                        <td class="px-5 py-3 max-w-md">
                            <p class="font-medium truncate">{{ $link->short_url }}</p>
                            {{-- Plain text on purpose: the destination may be harmful. --}}
                            <p class="text-xs text-slate-500 break-all">{{ $link->destination_url }}</p>
                        </td>
                        <td data-label="Owner" class="px-5 py-3 text-slate-400">
                            @if ($link->user)
                                <a href="{{ route('super-admin.users.show', $link->user) }}" class="hover:text-primary transition-colors">{{ $link->user->email }}</a>
                            @else
                                Deleted account
                            @endif
                        </td>
                        <td data-label="Clicks" class="px-5 py-3">{{ number_format($link->clicks_count) }}</td>
                        <td data-label="Status" class="px-5 py-3 whitespace-nowrap">
                            @if ($link->is_spam_detected)
                                <span class="px-2 py-0.5 rounded-full text-xs bg-red-500/10 text-red-400">Blocked</span>
                            @elseif ($link->isBlocked())
                                <span class="px-2 py-0.5 rounded-full text-xs bg-red-500/10 text-red-400">Blocked website</span>
                            @elseif ($link->isAccessible())
                                <span class="px-2 py-0.5 rounded-full text-xs bg-emerald-500/10 text-emerald-400">Open</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-xs bg-slate-500/10 text-slate-400">Paused or expired</span>
                            @endif
                        </td>
                        <td data-label="Created" class="px-5 py-3 text-slate-500 whitespace-nowrap">{{ $link->created_at->format('d M Y') }}</td>
                        <td data-label="Actions" class="px-5 py-3 text-right">
                            <form method="POST" action="{{ route('super-admin.links.toggle-blocked', $link) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-xs hover:underline {{ $link->is_spam_detected ? 'text-emerald-400' : 'text-red-400' }}">{{ $link->is_spam_detected ? 'Unblock' : 'Block' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-slate-400">No links found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($links->hasPages())
            <div class="px-5 py-4 border-t border-border-dark">{{ $links->links() }}</div>
        @endif
    </div>

    {{-- Websites --}}
    <form method="POST" action="{{ route('super-admin.links.websites') }}" class="glass-card rounded-xl p-5 space-y-5">
        @csrf
        @method('PUT')
        <div>
            <h3 class="text-sm font-semibold">Dangerous websites</h3>
            <p class="text-xs text-slate-400 mt-1">
                Links to websites on <a href="https://github.com/hagezi/dns-blocklists#tif" target="_blank" rel="noopener" class="text-primary hover:underline">HaGeZi's threat list</a> do not open, and nobody can make new ones.
                @if (! $threatListDate)
                    <span class="text-amber-400">The list has not been downloaded yet.</span>
                @elseif ($threatListDate->lt(now()->subDays(3)))
                    <span class="text-amber-400">Last updated {{ $threatListDate->diffForHumans() }}. It should update every day, so check that the scheduler's cron job runs.</span>
                @else
                    Last updated {{ $threatListDate->diffForHumans() }}.
                @endif
            </p>
        </div>
        @foreach ([
            'blocklist' => ['Also block', 'One website per line, such as bad.example. Its subdomains are blocked too, and it works at once.', $blocklist],
            'allowlist' => ['Always allow', 'Websites that are blocked by mistake. This wins over the threat list and over "Also block".', $allowlist],
        ] as $name => [$label, $help, $websites])
            <div>
                <label for="{{ $name }}" class="text-sm font-semibold">{{ $label }}</label>
                <p class="text-xs text-slate-400 mt-1 mb-2">{{ $help }}</p>
                <textarea name="{{ $name }}" id="{{ $name }}" rows="5"
                          class="w-full bg-black/30 border border-border-dark rounded-lg px-3 py-2 text-xs text-white font-mono focus:outline-none focus:border-primary">{{ old($name, implode("\n", $websites)) }}</textarea>
            </div>
        @endforeach
        <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary/90 text-white text-sm rounded-lg">Save</button>
    </form>
</div>
@endsection
