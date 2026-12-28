<?php

namespace App\Mcp\Tools\Users;

use App\Actions\Users\UpdateUserAction;
use App\Mcp\Tools\AdminTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Set a new password for an account. Prefer "Forgot password" on the sign-in page, because a password given here stays readable in this conversation. If it is your own account, Claude is disconnected.')]
#[IsDestructive]
class SetUserPassword extends AdminTool
{
    public function __construct(private readonly UpdateUserAction $updateUser) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the account.')->required(),
            'password' => $schema->string()->min(8)->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $user  = $this->find(User::query(), $input);
        $input = $this->validate($input, ['password' => ['required', 'string', 'min:8']]);

        $this->updateUser->execute($user, $input);

        return ['password_changed_for' => $user->email];
    }
}
