{{-- Privacy policy and terms: a table of contents beside the text. $sections maps an element id to its heading. --}}
@props(['title', 'updated', 'sections'])

<div class="shell">
    <x-public.page-header eyebrow="Legal" :title="$title" :lead="$intro" />

    <div class="panel grid gap-10 lg:grid-cols-[15rem_1fr] lg:gap-16">
        <aside>
            <nav class="lg:sticky lg:top-28" aria-labelledby="toc-heading">
                <h2 id="toc-heading" class="text-sm font-semibold">On this page</h2>
                <ul class="mt-2 text-sm">
                    @foreach ($sections as $id => $heading)
                        <li><a href="#{{ $id }}" class="inline-block py-1 pointer-coarse:py-2 hover:text-accent">{{ $heading }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </aside>

        <div class="min-w-0">
            <p class="text-sm text-muted">Last updated: {{ $updated }}</p>
            {{ $slot }}
        </div>
    </div>
</div>
