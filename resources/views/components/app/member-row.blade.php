@props(['member'])

<div class="flex items-center gap-3 py-3.5">
    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white/80 text-sm font-semibold text-accent shadow-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->user->name, 0, 1)) }}</span>
    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium text-ink">
            {{ $member->user->name }}
            @if($member->user_id === auth()->id())<span class="font-normal text-muted">(you)</span>@endif
        </p>
        <p class="truncate text-xs text-muted">{{ $member->user->email }}</p>
    </div>
    <x-app.badge class="capitalize" :tone="match($member->role) { 'owner' => 'violet', 'admin' => 'blue', default => 'neutral' }">{{ $member->role }}</x-app.badge>
    {{ $slot }}
</div>
