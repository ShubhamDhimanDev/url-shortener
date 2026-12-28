<?php

namespace App\Mcp\Tools\Users;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Find accounts. Newest first, 25 per page, deleted ones included.')]
#[IsReadOnly]
class ListUsers extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part of a name or email address.'),
            'role' => $schema->string()->description('The name of a role, such as individual or super_admin.'),
            'status' => $schema->string()->enum(['active', 'inactive', 'deleted']),
            'plan_id' => $schema->string()->description('Only accounts on this plan. The id from list_plans.'),
            'page' => $schema->integer()->min(1),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $filters = $this->validate($input, [
            'search'  => ['nullable', 'string'],
            'role'    => ['nullable', 'string', 'exists:roles,name'],
            'status'  => ['nullable', 'in:active,inactive,deleted'],
            'plan_id' => ['nullable', 'string', 'exists:plans,ulid'],
        ]);

        if (filled($filters['plan_id'] ?? null)) {
            $filters['plan_id'] = Plan::withTrashed()->where('ulid', $filters['plan_id'])->value('id');
        }

        return $this->page(
            User::with(['roles', 'subscription.plan'])->withTrashed()->adminFilter($filters)->latest(),
            $input,
            Describe::user(...),
        );
    }
}
