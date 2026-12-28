@props(['icon', 'tone' => 'violet'])

<span {{ $attributes->class(['icon-tile', "tone-{$tone}"]) }}><x-ui.icon :name="$icon" class="!text-[22px]" /></span>
