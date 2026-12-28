{{-- Stands in for a form control that the current plan does not include. --}}
<div class="flex flex-wrap items-center gap-x-2 gap-y-1 rounded-xl border border-dashed border-accent-soft bg-white/40 px-4 py-2.5 text-sm text-muted">
    <x-ui.icon name="lock" class="!text-[18px]" />
    {{ $slot }}
    <a href="{{ route('app.billing.plans') }}" class="font-medium text-accent hover:underline">See plans</a>
</div>
