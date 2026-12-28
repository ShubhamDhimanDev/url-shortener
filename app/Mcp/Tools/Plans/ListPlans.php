<?php

namespace App\Mcp\Tools\Plans;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Plan;
use App\Models\User;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('All plans in their order, with prices, features and number of subscriptions. Deleted ones are included.')]
#[IsReadOnly]
class ListPlans extends AdminTool
{
    protected function run(array $input, User $admin): array
    {
        return ['plans' => Plan::withTrashed()->with('features')->withCount('subscriptions')->orderBy('sort_order')->get()
            ->map(fn (Plan $plan) => [...Describe::plan($plan), 'subscriptions' => $plan->subscriptions_count])
            ->all()];
    }
}
