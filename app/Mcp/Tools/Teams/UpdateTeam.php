<?php

namespace App\Mcp\Tools\Teams;

use App\Http\Requests\SuperAdmin\UpdateTeamRequest;
use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Change the name or description of a team, or whether it is active. Only what you give is changed.')]
#[IsDestructive]
class UpdateTeam extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the team.')->required(),
            'name' => $schema->string(),
            'description' => $schema->string(),
            'is_active' => $schema->boolean(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $team  = $this->find(Team::query(), $input);
        $rules = (new UpdateTeamRequest)->rules();
        $team->update($this->validate([...$team->only(array_keys($rules)), ...$input], $rules));

        return Describe::team($team->load('owner', 'subscription.plan'));
    }
}
