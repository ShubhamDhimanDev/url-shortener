<?php

namespace App\Mcp\Tools\Users;

use App\Actions\Users\UpdateUserAction;
use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Give an account another role. The role super_admin gives full control over the site, so only use it when the super admin you work for asked for exactly that.')]
#[IsDestructive]
class SetUserRole extends AdminTool
{
    public function __construct(private readonly UpdateUserAction $updateUser) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the account.')->required(),
            'role' => $schema->string()->description('The name of a role, such as individual or super_admin.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $user = $this->find(User::query(), $input);
        $role = $this->validate($input, ['role' => ['required', 'string', 'exists:roles,name']])['role'];
        abort_if($user->is($admin) && $role !== 'super_admin', 422, 'You cannot take the super admin role from the account that Claude is connected with.');

        $this->updateUser->execute($user, ['role' => $role]);

        return Describe::user($user->load('roles', 'subscription.plan'));
    }
}
