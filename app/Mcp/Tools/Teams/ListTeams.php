<?php

namespace App\Mcp\Tools\Teams;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Find teams. Newest first, 25 per page, deleted ones included.')]
#[IsReadOnly]
class ListTeams extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part of a name or slug.'),
            'status' => $schema->string()->enum(['active', 'inactive', 'deleted']),
            'page' => $schema->integer()->min(1),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $filters = $this->validate($input, [
            'search' => ['nullable', 'string'],
            'status' => ['nullable', 'in:active,inactive,deleted'],
        ]);

        return $this->page(
            Team::with(['owner', 'subscription.plan'])->withTrashed()->withCount('members')->adminFilter($filters)->latest(),
            $input,
            fn (Team $team) => [...Describe::team($team), 'members' => $team->members_count],
        );
    }
}
