<?php

namespace App\Mcp\Tools\Teams;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Bring back a deleted team.')]
#[IsDestructive(false)]
class RestoreTeam extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the team.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $team = $this->find(Team::onlyTrashed(), $input);
        $team->restore();

        return Describe::team($team->load('owner', 'subscription.plan'));
    }
}
