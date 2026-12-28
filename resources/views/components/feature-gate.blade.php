@props(['feature', 'label' => null])

@php
    $user = auth()->user();
    $entity = session('active_team_id')
        ? optional($user->teamMemberships()->where('team_id', session('active_team_id'))->first())->team ?? $user
        : $user;

    $service = \App\Services\FeatureService::for($entity);
    $hasFeature = $service->can($feature);
@endphp

@if($hasFeature)
    {{ $slot }}
@else
    <section class="glass flex flex-wrap items-center gap-4 p-5 sm:p-6">
        <x-app.icon-tile icon="lock" />
        <div class="min-w-0 flex-1 basis-60">
            <p class="text-sm font-semibold text-ink">{{ $label ?? ucfirst(str_replace('_', ' ', $feature)) }} is not included in your plan</p>
            <p class="mt-0.5 text-sm text-muted">Upgrade to use it.</p>
        </div>
        <x-app.button variant="secondary" size="sm" :href="route('app.billing.plans')" arrow>See plans</x-app.button>
    </section>
@endif
