@props(['name'])

@php
    // An icon that is not in the list would show up as its name in plain text.
    throw_if(! app()->isProduction() && ! in_array($name, config('icons'), true), "Add the icon \"{$name}\" to config/icons.php.");
@endphp

<span {{ $attributes->merge(['class' => 'material-symbols-outlined']) }} aria-hidden="true">{{ $name }}</span>
