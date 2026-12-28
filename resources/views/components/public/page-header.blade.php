{{-- Opening section of an inner page. Buttons go in the slot. --}}
@props(['eyebrow', 'title', 'lead' => null])

<section class="panel">
    <p class="eyebrow">{{ $eyebrow }}</p>
    <h1 class="h-page mt-3 max-w-3xl">{{ $title }}</h1>
    @if ($lead)
        <p class="mt-4 max-w-2xl text-lg">{{ $lead }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-7 flex flex-wrap gap-3">{{ $slot }}</div>
    @endif
</section>
