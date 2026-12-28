<?php

namespace App\Mcp\Tools\Users;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Bring back a deleted account.')]
#[IsDestructive(false)]
class RestoreUser extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the account.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $user = $this->find(User::onlyTrashed(), $input);
        $user->restore();

        return Describe::user($user->load('roles', 'subscription.plan'));
    }
}
