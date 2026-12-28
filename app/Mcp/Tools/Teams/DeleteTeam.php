<?php

namespace App\Mcp\Tools\Teams;

use App\Mcp\Tools\AdminTool;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Delete a team. restore_team brings it back.')]
#[IsDestructive]
class DeleteTeam extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the team.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $team = $this->find(Team::query(), $input);
        $team->delete();

        return ['deleted' => $team->name];
    }
}
