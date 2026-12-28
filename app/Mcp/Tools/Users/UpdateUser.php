<?php

namespace App\Mcp\Tools\Users;

use App\Actions\Users\UpdateUserAction;
use App\Http\Requests\SuperAdmin\UpdateUserRequest;
use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Change an account: name, email address, time zone, language, or whether it is active. A deactivated account cannot sign in. A new email address has to be verified again. Only what you give is changed.')]
#[IsDestructive]
class UpdateUser extends AdminTool
{
    public function __construct(private readonly UpdateUserAction $updateUser) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the account.')->required(),
            'name' => $schema->string(),
            'email' => $schema->string(),
            'timezone' => $schema->string()->description('Such as Asia/Kolkata.'),
            'locale' => $schema->string()->description('Such as en.'),
            'is_active' => $schema->boolean(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $user = $this->find(User::query(), $input);
        abort_if($user->is($admin) && ($input['is_active'] ?? true) == false, 422, 'You cannot deactivate the account that Claude is connected with.');

        $fields = ['name', 'email', 'timezone', 'locale', 'is_active'];
        $rules  = Arr::only(UpdateUserRequest::rulesFor($user), $fields);
        $this->updateUser->execute($user, $this->validate([...$user->only($fields), ...Arr::only($input, $fields)], $rules));

        return Describe::user($user->load('roles', 'subscription.plan'));
    }
}
