@extends('layouts.super-admin')
@section('title', 'Claude')
@section('page-title', 'Claude connector')

@section('content')
<div class="space-y-6 max-w-5xl">

    {{-- How to connect --}}
    <div class="glass-card rounded-xl p-5 space-y-3 text-sm">
        <h3 class="font-semibold">Connect Claude</h3>
        <p class="text-slate-400">Claude can then do what you can do in this panel, except signing in as a customer. In Claude, open <a href="https://claude.ai/customize/connectors" target="_blank" rel="noopener" class="text-primary hover:underline">the connector settings</a>, add a custom connector with this address, and press Connect:</p>
        <code class="block bg-black/30 border border-border-dark rounded-lg px-3 py-2 select-all break-all">{{ url('/mcp') }}</code>
        <p class="text-slate-400">Keep Claude's question before each change switched on. Customers write tickets, names and links, and that text could try to give Claude orders.</p>
    </div>

    {{-- Connections --}}
    <div class="glass-card rounded-xl overflow-x-auto">
        <h3 class="px-5 py-4 text-sm font-semibold border-b border-border-dark">Connected now</h3>
        <table class="sa-table w-full text-sm">
            <thead class="border-b border-border-dark">
                <tr class="text-xs text-slate-400 uppercase tracking-wider">
                    <th class="text-left px-5 py-3">App</th>
                    <th class="text-left px-5 py-3">Super admin</th>
                    <th class="text-left px-5 py-3">Last renewed</th>
                    <th class="px-5 py-3"><span class="sr-only">Action</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-dark">
                @forelse ($connections as $connection)
                    <tr>
                        <td class="px-5 py-3">
                            {{ $connection->client->name }}
                            <p class="text-xs text-slate-500">{{ parse_url($connection->client->redirect_uris[0] ?? '', PHP_URL_HOST) }}</p>
                        </td>
                        <td data-label="Super admin" class="px-5 py-3 text-slate-400">{{ $connection->user?->email ?? 'Deleted account' }}</td>
                        <td data-label="Last renewed" class="px-5 py-3 text-slate-500 whitespace-nowrap">{{ $connection->created_at->diffForHumans() }}</td>
                        <td data-label="Actions" class="px-5 py-3 text-right">
                            <form method="POST" action="{{ route('super-admin.claude.disconnect', $connection->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 bg-red-500/10 hover:bg-red-500/20 text-red-400 text-xs rounded-lg">Disconnect</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-12 text-center text-slate-400">Claude is not connected.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- What Claude changed --}}
    <div class="glass-card rounded-xl overflow-x-auto">
        <h3 class="px-5 py-4 text-sm font-semibold border-b border-border-dark">Changes made by Claude</h3>
        <table class="sa-table w-full text-sm">
            <tbody class="divide-y divide-border-dark">
                @forelse ($changes as $change)
                    <tr>
                        <td class="px-5 py-3 align-top">
                            {{ $change->description }}
                            <p class="text-xs text-slate-500 break-all font-mono mt-1">{{ json_encode($change->properties, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</p>
                        </td>
                        <td data-label="Super admin" class="px-5 py-3 align-top text-slate-400">{{ $change->causer?->email ?? 'Deleted account' }}</td>
                        <td data-label="When" class="px-5 py-3 align-top text-slate-500 whitespace-nowrap">{{ $change->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="px-5 py-12 text-center text-slate-400">Claude has not changed anything yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if ($changes->hasPages())
            <div class="px-5 py-4 border-t border-border-dark">{{ $changes->links() }}</div>
        @endif
    </div>
</div>
@endsection
