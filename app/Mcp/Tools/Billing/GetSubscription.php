<?php

namespace App\Mcp\Tools\Billing;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('One subscription with its newest invoices.')]
#[IsReadOnly]
class GetSubscription extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the subscription.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $subscription = $this->find(Subscription::withTrashed()->with(['plan', 'subscribable']), $input);

        return [
            ...Describe::subscription($subscription),
            'newest_invoices' => $subscription->invoices()->with(['subscribable', 'plan'])->latest()->limit(10)->get()->map(Describe::invoice(...)),
        ];
    }
}
