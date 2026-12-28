@props(['label', 'name', 'for' => null, 'hint' => null, 'required' => false, 'bag' => 'default'])

<div {{ $attributes }}>
    <label for="{{ $for ?? $name }}" class="field-label">
        {{ $label }}@if($required)<span class="text-danger" aria-hidden="true"> *</span>@endif
    </label>
    {{ $slot }}
    @error($name, $bag)
        <p class="field-error" role="alert">{{ $message }}</p>
    @enderror
    @if($hint)
        <p class="field-hint">{{ $hint }}</p>
    @endif
</div>
