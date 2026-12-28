<?php

namespace App\Mcp\Tools\Billing;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Cancel a subscription in our records. It runs until the end of the paid period, and the customer gets an email. The payment gateway is not told.')]
#[IsDestructive]
class CancelSubscription extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the subscription.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $subscription = $this->find(Subscription::with(['plan', 'subscribable']), $input);
        $subscription->cancelAsAdmin();

        return Describe::subscription($subscription);
    }
}
