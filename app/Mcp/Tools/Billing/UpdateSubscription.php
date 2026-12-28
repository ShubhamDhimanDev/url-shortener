<?php

namespace App\Mcp\Tools\Billing;

use App\Http\Requests\SuperAdmin\UpdateSubscriptionRequest;
use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Change the plan, status or dates of a subscription in our records. The payment gateway is not told. A new status can send the customer an email. Only what you give is changed.')]
#[IsDestructive]
class UpdateSubscription extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the subscription.')->required(),
            'plan_id' => $schema->string()->description('The id from list_plans.'),
            'status' => $schema->string()->enum(Subscription::STATUSES),
            'current_period_start' => $schema->string()->description('A date, as YYYY-MM-DD.'),
            'current_period_end' => $schema->string()->description('A date, as YYYY-MM-DD.'),
            'ends_at' => $schema->string()->description('A date, as YYYY-MM-DD.'),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $subscription = $this->find(Subscription::query(), $input);
        $rules        = (new UpdateSubscriptionRequest)->rules();

        if (isset($input['plan_id'])) {
            $input['plan_id'] = Plan::where('ulid', $input['plan_id'])->value('id') ?? abort(404, 'There is no plan with this id.');
        }

        $subscription->update($this->validate([...$subscription->only(array_keys($rules)), ...$input], $rules));

        return Describe::subscription($subscription->load('plan', 'subscribable'));
    }
}
