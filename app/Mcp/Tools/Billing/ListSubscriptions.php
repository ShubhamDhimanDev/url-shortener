<?php

namespace App\Mcp\Tools\Billing;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Subscriptions of users and teams. Newest first, 25 per page.')]
#[IsReadOnly]
class ListSubscriptions extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(Subscription::STATUSES),
            'plan_id' => $schema->string()->description('The id from list_plans.'),
            'gateway' => $schema->string()->description('Such as razorpay, or none for the Free plan.'),
            'search' => $schema->string()->description('Part of the subscription id of the payment gateway.'),
            'page' => $schema->integer()->min(1),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $filters = $this->validate($input, [
            'status'  => ['nullable', Rule::in(Subscription::STATUSES)],
            'plan_id' => ['nullable', 'string', 'exists:plans,ulid'],
            'gateway' => ['nullable', 'string'],
            'search'  => ['nullable', 'string'],
        ]);

        if (filled($filters['plan_id'] ?? null)) {
            $filters['plan_id'] = Plan::withTrashed()->where('ulid', $filters['plan_id'])->value('id');
        }

        return $this->page(
            Subscription::with(['plan', 'subscribable'])->withTrashed()->adminFilter($filters)->latest(),
            $input,
            Describe::subscription(...),
        );
    }
}
