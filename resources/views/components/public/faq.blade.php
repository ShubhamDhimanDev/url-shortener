{{--
    Questions that open on click, with the same text as structured data.
    $items is a list of ['q' => question, 'a' => answer, 'link' => [label, address] or nothing].
--}}
@props(['items'])

@push('head')
    <x-seo.json-ld :data="[
        '@type'      => 'FAQPage',
        'mainEntity' => array_map(fn ($item) => [
            '@type'          => 'Question',
            'name'           => $item['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
        ], $items),
    ]" />
@endpush

<div {{ $attributes->class('grid gap-3') }}>
    @foreach ($items as $item)
        <details class="glass group" name="faq">
            <summary class="flex list-none items-center justify-between gap-4 rounded-card px-5 py-4 font-medium text-ink [&::-webkit-details-marker]:hidden">
                <h3 class="text-[length:inherit] font-[inherit] tracking-normal">{{ $item['q'] }}</h3>
                <x-ui.icon name="add" class="text-xl! transition-transform group-open:rotate-45" />
            </summary>
            <p class="max-w-[60ch] px-5 pb-5 leading-relaxed">{{ $item['a'] }} @isset($item['link'])<a href="{{ $item['link'][1] }}" class="link">{{ $item['link'][0] }}</a>.@endisset</p>
        </details>
    @endforeach
</div>
