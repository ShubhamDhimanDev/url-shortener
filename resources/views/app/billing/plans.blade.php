@extends('layouts.app')
@section('title', 'Plans')
@section('page-title', 'Plans')

@section('content')
<div class="max-w-6xl space-y-5">
    <p class="text-sm text-muted">
        You're on the <strong class="font-semibold text-ink">{{ $currentPlan?->name ?? 'Free' }}</strong> plan.
        Changes apply to <strong class="font-semibold text-ink">{{ $entity instanceof \App\Models\Team ? $entity->name : 'your personal account' }}</strong>.
    </p>
    <p class="alert"><x-ui.icon name="info" class="!text-[20px]" /> {{ \App\Support\PublicPlans::PAYMENT_NOTE }}</p>

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach($plans as $plan)
            @php $isCurrent = $currentPlan ? $currentPlan->id === $plan->id : $plan->slug === 'free'; @endphp
            <section @class(['glass flex flex-col p-6', 'ring-2 ring-accent' => $isCurrent])>
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-ink">{{ $plan->name }}</h2>
                    @if($isCurrent)<x-app.badge tone="violet" icon="check">Current</x-app.badge>@endif
                </div>
                <p class="mt-3 text-4xl font-semibold tracking-tight text-ink">
                    {{ $publicPlans[$plan->slug]['price'] }}
                    <span class="text-sm font-normal tracking-normal text-muted">a month</span>
                </p>
                @if($plan->description)<p class="mt-2 text-sm text-muted">{{ $plan->description }}</p>@endif

                <ul class="my-6 flex-1 space-y-2.5 border-t border-line pt-5">
                    @foreach($publicPlans[$plan->slug]['features'] as $feature)
                        <x-app.plan-feature>{{ $feature }}</x-app.plan-feature>
                    @endforeach
                </ul>

                @unless($isCurrent)
                    <form method="POST" action="{{ route('app.billing.subscribe') }}">
                        @csrf
                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                        <x-app.button type="submit" class="w-full justify-center" :variant="$plan->price_monthly > ($currentPlan?->price_monthly ?? 0) ? 'primary' : 'secondary'" arrow>
                            {{ $plan->price_monthly > ($currentPlan?->price_monthly ?? 0) ? 'Upgrade' : 'Switch' }} to {{ $plan->name }}
                        </x-app.button>
                    </form>
                @endunless
            </section>
        @endforeach
    </div>
</div>
@endsection
