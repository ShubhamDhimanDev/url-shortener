@props(['user'])

@if($user->avatar)
    <img src="{{ Str::startsWith($user->avatar, ['http://', 'https://']) ? $user->avatar : Storage::disk('public')->url($user->avatar) }}" alt="" {{ $attributes->class('size-10 shrink-0 rounded-full object-cover ring-2 ring-white') }}>
@else
    <span aria-hidden="true" {{ $attributes->class('flex size-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-violet-200 to-blue-200 text-sm font-semibold text-violet-900 ring-2 ring-white') }}>{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
@endif
