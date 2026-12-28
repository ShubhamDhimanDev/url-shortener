<?php

namespace App\Mcp\Tools\Users;

use App\Actions\Users\CreateUserAction;
use App\Http\Requests\SuperAdmin\StoreUserRequest;
use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Create an account. It gets the Free plan and a verification email, unless it is a super admin. Leave the password out if you can: the person then sets one with "Forgot password".')]
#[IsDestructive]
class CreateUser extends AdminTool
{
    public function __construct(private readonly CreateUserAction $createUser) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->required(),
            'email' => $schema->string()->required(),
            'password' => $schema->string()->min(8),
            'role' => $schema->string()->description('The name of a role, such as individual or super_admin.'),
            'is_active' => $schema->boolean()->description('Default: true.'),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $input['password'] ??= Str::password(32);
        $input['password_confirmation'] = $input['password'];

        $user = $this->createUser->execute($this->validate($input, (new StoreUserRequest)->rules()));

        return Describe::user($user->load('roles', 'subscription.plan'));
    }
}
