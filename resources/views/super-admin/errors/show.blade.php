@extends('layouts.super-admin')
@section('title', 'Error')
@section('page-title', 'Error')

@section('header-actions')
    <a href="{{ route('super-admin.errors.index') }}" class="px-3 py-2 bg-white/5 hover:bg-white/10 text-sm rounded-lg transition-colors">← Back</a>
@endsection

@section('content')
<div class="space-y-4 max-w-5xl">
    <div class="glass-card rounded-xl p-5 space-y-5">
        <div>
            <h3 class="font-semibold whitespace-pre-line [overflow-wrap:anywhere]">{{ $error->message ?: $error->shortType() }}</h3>
            <p class="text-xs text-slate-500 mt-2 [overflow-wrap:anywhere]">{{ $error->type }}</p>
        </div>

        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            @foreach ([
                'In the code'  => $error->location ?? 'Unknown',
                'Happened in'  => $error->happened_in,
                'Times'        => number_format($error->times) . ($error->failed_jobs ? " ({$error->failed_jobs} background " . Str::plural('job', $error->failed_jobs) . ' given up)' : ''),
                'First and last' => $error->first_seen_at->format('d M Y, H:i') . ' to ' . $error->last_seen_at->format('d M Y, H:i') . ' UTC',
            ] as $label => $value)
                <div>
                    <dt class="text-xs text-slate-400">{{ $label }}</dt>
                    <dd class="mt-0.5 [overflow-wrap:anywhere]">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <form method="POST" action="{{ route('super-admin.errors.update', $error) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="solved" value="{{ $error->solved_at ? 0 : 1 }}" />
            <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary/90 text-white text-sm rounded-lg">{{ $error->solved_at ? 'Open again' : 'Mark as solved' }}</button>
        </form>
    </div>

    <div class="glass-card rounded-xl p-5">
        <h3 class="text-sm font-semibold">Steps that led to it, newest first</h3>
        <pre class="mt-3 text-xs text-slate-400 font-mono whitespace-pre-wrap [overflow-wrap:anywhere]">{{ $error->trace }}</pre>
    </div>

    <p class="text-xs text-slate-500">To find the cause, ask Claude to look at error {{ $error->ulid }} through the connector.</p>
</div>
@endsection
