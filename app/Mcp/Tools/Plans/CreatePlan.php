<?php

namespace App\Mcp\Tools\Plans;

use App\Actions\Plans\SavePlanAction;
use App\Http\Requests\SuperAdmin\StorePlanRequest;
use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Add a plan. It is active and public unless you say otherwise.')]
#[IsDestructive]
class CreatePlan extends AdminTool
{
    public function __construct(private readonly SavePlanAction $savePlan) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->required(),
            'description' => $schema->string(),
            'price_monthly' => $schema->number()->min(0)->required(),
            'price_yearly' => $schema->number()->min(0)->required(),
            'currency' => $schema->string()->description('Three letters, such as INR.'),
            'trial_days' => $schema->integer()->min(0),
            'is_active' => $schema->boolean(),
            'is_public' => $schema->boolean()->description('Whether visitors see it on the pricing page.'),
            'features' => $schema->object(array_fill_keys(Plan::FEATURE_KEYS, $schema->string()))
                ->description('Values as text: 1 or 0 for yes or no, a number for a limit, -1 for no limit.'),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $input['features'] = array_map(strval(...), $input['features'] ?? []);
        $plan = $this->savePlan->create($this->validate($input, (new StorePlanRequest)->rules()));

        return Describe::plan($plan->load('features'));
    }
}
