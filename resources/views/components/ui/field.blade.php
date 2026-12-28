{{-- A labelled input with its error message. Extra attributes go on the input. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'id' => null, 'bag' => 'default'])

@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($name);
    $describedBy = $error ? "{$id}-error" : ($hint ? "{$id}-hint" : null);
@endphp

<div>
    <div class="flex items-baseline justify-between gap-4">
        <label for="{{ $id }}" class="field-label">{{ $label }}</label>
        {{ $action ?? '' }}
    </div>

    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => 'field']) }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}"
            @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => 'field']) }} />
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="field-error">{{ $error }}</p>
    @elseif ($hint)
        <p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>
    @endif
</div>
