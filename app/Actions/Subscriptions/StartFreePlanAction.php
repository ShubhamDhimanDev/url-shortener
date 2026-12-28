<?php

namespace App\Actions\Subscriptions;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\User;

class StartFreePlanAction
{
    /**
     * Put a new account or team on the Free plan, so that the plan's limits apply.
     *
     * No payment gateway is involved and no event fires: nobody needs a subscription
     * email for something they did not order.
     */
    public function execute(User|Team $entity): ?Subscription
    {
        $plan = Plan::free();

        if ($plan === null || $entity->subscriptions()->exists()) {
            return null;
        }

        return $entity->subscriptions()->create([
            'plan_id'              => $plan->id,
            'gateway'              => 'none',
            'status'               => 'active',
            'current_period_start' => now(),
        ]);
    }
}
