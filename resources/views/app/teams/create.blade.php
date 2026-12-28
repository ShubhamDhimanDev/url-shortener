@extends('layouts.app')
@php $title = $isUpgrade ? 'Upgrade to a team' : 'Create a team'; @endphp
@section('title', $title)
@section('page-title', $title)

@section('content')
<div class="max-w-xl">
    <x-app.card>
        <form method="POST" action="{{ route('app.teams.store') }}" class="space-y-5">
            @csrf
            @if($isUpgrade)
                <p class="text-sm text-body">Name your team now and invite people next. You keep your account and your personal workspace.</p>
            @endif
            <x-app.field label="Team name" name="name" required>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required class="field">
            </x-app.field>
            <x-app.field label="Description" name="description">
                <textarea name="description" id="description" rows="3" placeholder="What is this team for?" class="field">{{ old('description') }}</textarea>
            </x-app.field>
            @if($isUpgrade && $links + $domains > 0)
                <div>
                    <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-white bg-white/50 px-4 py-3">
                        <input type="checkbox" name="move_links" value="1" @checked(old('move_links', $errors->isEmpty())) aria-describedby="move-hint" class="check mt-0.5">
                        <span class="text-sm font-medium text-ink">
                            Move my {{ collect([
                                $links ? $links . ' ' . Str::plural('link', $links) : null,
                                $domains ? $domains . ' ' . Str::plural('domain', $domains) : null,
                            ])->filter()->join(' and ') }} to the team
                        </span>
                    </label>
                    <p id="move-hint" class="field-hint">Everyone in the team can then see and change them. The short links and their clicks stay the same. You can't move them back. Links you made this month count towards the team's monthly limit.</p>
                </div>
            @endif
            <p class="text-sm text-muted">A team has its own plan and starts on Free.</p>
            <div class="flex flex-wrap-reverse justify-end gap-3">
                <x-app.button variant="secondary" :href="route('app.teams.index')">Cancel</x-app.button>
                <x-app.button type="submit" arrow>{{ $isUpgrade ? 'Upgrade to a team' : 'Create team' }}</x-app.button>
            </div>
        </form>
    </x-app.card>
</div>
@endsection
