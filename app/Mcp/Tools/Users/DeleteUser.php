<?php

namespace App\Mcp\Tools\Users;

use App\Mcp\Tools\AdminTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Delete an account. restore_user brings it back. Super admins cannot be deleted.')]
#[IsDestructive]
class DeleteUser extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the account.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $user = $this->find(User::query(), $input);
        $user->deleteAsAdmin();

        return ['deleted' => $user->email];
    }
}
