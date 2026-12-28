@props(['team', 'meta'])

<article class="glass glass-link flex flex-col gap-5 p-5 sm:p-6">
    <div class="flex flex-wrap items-start gap-x-4 gap-y-3">
        <x-app.team-avatar :team="$team" />
        <div class="min-w-0 flex-1 basis-40">
            <h3 class="text-base wrap-anywhere font-semibold text-ink">{{ $team->name }}</h3>
            @if($team->description)<p class="line-clamp-2 text-sm text-muted">{{ $team->description }}</p>@endif
            <p class="mt-1 text-sm wrap-anywhere text-muted">{{ $meta }}</p>
        </div>
        @if(session('active_team_id') == $team->id)<x-app.badge tone="green" icon="check">Working here</x-app.badge>@endif
    </div>
    <div class="mt-auto flex items-center gap-2">
        <x-app.button variant="secondary" size="sm" :href="route('app.teams.show', $team->ulid)" class="mr-auto" arrow>View team</x-app.button>
        @if(session('active_team_id') != $team->id)
            <form method="POST" action="{{ route('app.teams.switch-context') }}">
                @csrf
                <input type="hidden" name="team_id" value="{{ $team->id }}">
                <x-app.icon-button type="submit" icon="swap_horiz" label="Work in this team" />
            </form>
        @endif
        {{ $slot }}
    </div>
</article>
