<?php

namespace App\Mcp\Tools\Plans;

use App\Mcp\Tools\AdminTool;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Set the order in which the plans are shown.')]
#[IsDestructive(false)]
class ReorderPlans extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'ids' => $schema->array()->items($schema->string())->description('The ids of all plans, in the new order.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $ids = $this->validate($input, [
            'ids'   => ['required', 'array'],
            'ids.*' => ['string', 'distinct', 'exists:plans,ulid'],
        ])['ids'];

        $plans = Plan::withTrashed()->whereIn('ulid', $ids)->pluck('id', 'ulid');
        Plan::reorder(array_map(fn (string $id) => $plans[$id], $ids));

        return ['order' => Plan::orderBy('sort_order')->pluck('name')->all()];
    }
}
