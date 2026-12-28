@props(['link'])

<article {{ $attributes->class('flex flex-col gap-4 sm:flex-row sm:items-center') }}>
    <div class="flex min-w-0 flex-1 items-start gap-4">
        <x-app.favicon :url="$link->destination_url" />

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('app.links.show', $link->ulid) }}" class="max-w-full truncate py-0.5 text-sm font-semibold text-ink hover:text-accent">{{ $link->title ?: $link->short_code }}</a>

                @if($link->isBlocked())
                    <x-app.badge tone="red" icon="block">Blocked</x-app.badge>
                @elseif($link->is_expired)
                    <x-app.badge tone="red" icon="schedule">Expired</x-app.badge>
                @elseif($link->is_active)
                    <x-app.badge tone="green" icon="check">Active</x-app.badge>
                @else
                    <x-app.badge icon="pause">Inactive</x-app.badge>
                @endif

                @if($link->is_password_protected)
                    <x-app.badge tone="amber" icon="lock">Password</x-app.badge>
                @endif

                @foreach($link->tags as $tag)
                    <x-app.tag :tag="$tag" />
                @endforeach
            </div>

            <div class="mt-1 flex items-center gap-1">
                <a href="{{ $link->short_url }}" target="_blank" rel="noopener" class="truncate py-1 text-sm font-medium text-accent hover:underline">{{ $link->short_url }}</a>
                <x-app.copy-button :value="$link->short_url" />
            </div>
            <p class="truncate text-xs text-muted" title="{{ $link->destination_url }}">{{ $link->destination_url }}</p>
        </div>
    </div>

    <div class="flex shrink-0 flex-col gap-3 pl-15 sm:flex-row sm:items-center sm:gap-5 sm:pl-0">
        <div class="flex flex-wrap items-baseline gap-x-2 sm:block sm:text-right">
            <p class="text-sm font-semibold tabular-nums text-ink">{{ number_format($link->clicks_count) }} {{ Str::plural('click', $link->clicks_count) }}</p>
            <p class="text-xs text-muted">{{ $link->created_at->diffForHumans() }}</p>
        </div>

        <div class="flex items-center gap-1.5">
            <x-app.icon-button icon="bar_chart" label="Analytics" :href="route('app.analytics.show', $link->ulid)" />
            <x-app.icon-button icon="edit" label="Edit" :href="route('app.links.edit', $link->ulid)" />
            <form method="POST" action="{{ route('app.links.toggle', $link->ulid) }}">
                @csrf @method('PATCH')
                <x-app.icon-button type="submit" :icon="$link->is_active ? 'pause' : 'play_arrow'" :label="$link->is_active ? 'Deactivate' : 'Activate'" />
            </form>
            <form method="POST" action="{{ route('app.links.destroy', $link->ulid) }}" onsubmit="return confirm('Delete this link? This action cannot be undone.')">
                @csrf @method('DELETE')
                <x-app.icon-button type="submit" icon="delete" label="Delete" danger />
            </form>
        </div>
    </div>
</article>
