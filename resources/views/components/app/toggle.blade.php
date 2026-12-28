@props(['name', 'label', 'checked' => false, 'hint' => null])

{{-- The hidden 0 makes switching off reach the server: an unticked box sends nothing. --}}
<label class="flex cursor-pointer items-start gap-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <span class="relative mt-0.5 shrink-0">
        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) class="peer sr-only">
        <span class="block h-6 w-11 rounded-full bg-slate-300 shadow-inner transition-colors peer-checked:bg-ink peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-accent"></span>
        <span class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
    </span>
    <span>
        <span class="block text-sm font-medium text-body">{{ $label }}</span>
        @if($hint)<span class="block text-xs text-muted">{{ $hint }}</span>@endif
    </span>
</label>
