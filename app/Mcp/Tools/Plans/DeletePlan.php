<?php

namespace App\Mcp\Tools\Plans;

use App\Mcp\Tools\AdminTool;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Delete a plan. There is no tool to bring it back. A plan with running subscriptions cannot be deleted.')]
#[IsDestructive]
class DeletePlan extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the plan.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $plan = $this->find(Plan::query(), $input);
        $plan->deleteAsAdmin();

        return ['deleted' => $plan->name];
    }
}
