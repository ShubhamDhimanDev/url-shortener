@props(['value', 'label' => 'Copy short link'])

<button type="button" title="{{ $label }}" aria-label="{{ $label }}"
        x-data="{ copied: false }"
        x-on:click="navigator.clipboard.writeText(@js($value)).then(() => { copied = true; setTimeout(() => copied = false, 1600) })"
        {{ $attributes->class('inline-flex size-7 pointer-coarse:-my-2 pointer-coarse:size-10 shrink-0 items-center justify-center rounded-full text-muted transition hover:bg-white hover:text-accent') }}>
    <span class="material-symbols-outlined !text-[16px]" aria-hidden="true" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
</button>
