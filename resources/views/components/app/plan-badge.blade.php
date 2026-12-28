@props(['plan' => null])

<x-app.badge :tone="match($plan?->name) { 'Pro' => 'violet', 'Business' => 'amber', default => 'neutral' }" {{ $attributes }}>{{ $plan?->name ?? 'Free' }} plan</x-app.badge>
