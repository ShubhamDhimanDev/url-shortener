<?php

namespace App\Mcp\Tools\Plans;

use App\Actions\Plans\SavePlanAction;
use App\Http\Requests\SuperAdmin\UpdatePlanRequest;
use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Change a plan. This also counts for everyone who is on it. Only what you give is changed, also within features.')]
#[IsDestructive]
class UpdatePlan extends AdminTool
{
    public function __construct(private readonly SavePlanAction $savePlan) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the plan.')->required(),
            'name' => $schema->string(),
            'description' => $schema->string(),
            'price_monthly' => $schema->number()->min(0),
            'price_yearly' => $schema->number()->min(0),
            'currency' => $schema->string()->description('Three letters, such as INR.'),
            'trial_days' => $schema->integer()->min(0),
            'is_active' => $schema->boolean(),
            'is_public' => $schema->boolean()->description('Whether visitors see it on the pricing page.'),
            'features' => $schema->object(array_fill_keys(Plan::FEATURE_KEYS, $schema->string()))
                ->description('Values as text: 1 or 0 for yes or no, a number for a limit, -1 for no limit. An empty text removes the feature.'),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $plan  = $this->find(Plan::with('features'), $input);
        $rules = (new UpdatePlanRequest)->rules();

        $features = [...$plan->features->pluck('feature_value', 'feature_key'), ...($input['features'] ?? [])];
        $features = array_filter(array_map(strval(...), $features), fn (string $value) => $value !== '');

        $this->savePlan->update($plan, $this->validate([...$plan->only(array_keys($rules)), ...$input, 'features' => $features], $rules));

        return Describe::plan($plan->load('features'));
    }
}
