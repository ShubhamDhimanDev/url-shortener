@extends('layouts.app')
@section('title', 'Billing')
@section('page-title', 'Billing')

@section('content')
<div class="max-w-4xl space-y-5">
    <x-app.card>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="eyebrow">Current plan</p>
                <h2 class="mt-1 text-3xl font-semibold tracking-tight text-ink">{{ $activePlan?->name ?? 'Free' }}</h2>
                <p class="mt-2 text-sm text-muted">
                    @switch($subscription?->status)
                        @case(null) No payment needed. @break
                        @case('trialing') Trial ends {{ $subscription->trial_ends_at?->format('M j, Y') }}. @break
                        @case('cancelled') Cancelled.@if($subscription->ends_at) You have access until {{ $subscription->ends_at->format('M j, Y') }}.@endif @break
                        @case('active') Active.@if($subscription->current_period_end) Current period ends {{ $subscription->current_period_end->format('M j, Y') }}.@endif @break
                        @default {{ ucfirst(str_replace('_', ' ', $subscription->status)) }}.
                    @endswitch
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($subscription?->isActive() && ! $activePlan?->isFree())
                    <form method="POST" action="{{ route('app.billing.cancel') }}"
                          onsubmit="return confirm({{ Js::from("Cancel your subscription? You'll keep access until the billing period ends.") }})">
                        @csrf
                        <x-app.button type="submit" variant="danger">Cancel plan</x-app.button>
                    </form>
                @endif
                <x-app.button :href="route('app.billing.plans')" arrow>Change plan</x-app.button>
            </div>
        </div>

        @if($planFeatures)
            <ul class="mt-6 grid gap-x-6 gap-y-2.5 border-t border-line pt-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($planFeatures as $feature)
                    <x-app.plan-feature>{{ $feature }}</x-app.plan-feature>
                @endforeach
            </ul>
        @endif
    </x-app.card>

    <x-app.card title="Payment methods" icon="credit_card">
        <div class="space-y-3">
            @forelse($paymentMethods as $method)
                <div class="flex items-center gap-4 rounded-2xl border border-white bg-white/50 px-4 py-3">
                    <span class="material-symbols-outlined text-accent" aria-hidden="true">{{ $method->isCard() ? 'credit_card' : 'account_balance' }}</span>
                    <div class="flex-1 text-sm">
                        <p class="font-medium text-ink">{{ $method->brand ?: ($method->type === 'upi' ? 'UPI' : ucfirst($method->type)) }}</p>
                        @if($method->last_four)<p class="text-muted">Ends in {{ $method->last_four }}</p>@endif
                    </div>
                    @if($method->is_default)<x-app.badge tone="violet">Default</x-app.badge>@endif
                </div>
            @empty
                <p class="text-sm text-muted">No payment methods saved.</p>
            @endforelse
        </div>
    </x-app.card>

    <x-app.card title="Invoices" icon="receipt_long">
        @if($invoices->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-line text-left text-muted">
                        <tr>
                            <th class="pb-2 pr-4 font-medium">Date</th>
                            <th class="hidden pb-2 pr-4 font-medium sm:table-cell">Invoice</th>
                            <th class="hidden pb-2 pr-4 font-medium sm:table-cell">Total</th>
                            <th class="pb-2 pr-4 font-medium">Status</th>
                            <th class="pb-2"><span class="sr-only">Download</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line text-body">
                        @foreach($invoices as $invoice)
                            <tr>
                                <td class="whitespace-nowrap py-3 pr-4">
                                    {{ $invoice->created_at->format('M j, Y') }}
                                    <span class="block font-semibold tabular-nums text-ink sm:hidden">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</span>
                                </td>
                                <td class="hidden py-3 pr-4 font-mono text-xs sm:table-cell">{{ $invoice->gateway_invoice_id ?? $invoice->ulid }}</td>
                                <td class="hidden whitespace-nowrap py-3 pr-4 font-semibold tabular-nums text-ink sm:table-cell">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                                <td class="py-3 pr-4"><x-app.badge class="capitalize" :tone="match($invoice->status) { 'paid' => 'green', 'open' => 'amber', 'uncollectible' => 'red', default => 'neutral' }">{{ $invoice->status }}</x-app.badge></td>
                                <td class="py-2 text-right">@if($canDownloadInvoices)<x-app.icon-button icon="download" label="Download PDF" :href="route('app.billing.invoices.download', $invoice->ulid)" />@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $invoices->links('components.app.pagination') }}</div>
        @else
            <p class="text-sm text-muted">No invoices yet.</p>
        @endif
    </x-app.card>
</div>
@endsection
