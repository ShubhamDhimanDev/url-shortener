@if($paginator->hasPages())
    <nav class="flex items-center justify-between gap-4" aria-label="Pages">
        <p class="text-sm text-muted">{{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }}</p>
        <div class="flex gap-2">
            @unless($paginator->onFirstPage())
                <x-app.icon-button icon="chevron_left" label="Previous page" :href="$paginator->previousPageUrl()" />
            @endunless
            @if($paginator->hasMorePages())
                <x-app.icon-button icon="chevron_right" label="Next page" :href="$paginator->nextPageUrl()" />
            @endif
        </div>
    </nav>
@endif
