<?php

namespace App\Mcp\Tools\Users;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('One account with its newest links and invoices, its teams, and its page in the super admin panel, where a person can sign in as this customer.')]
#[IsReadOnly]
class GetUser extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the account.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $user = $this->find(User::withTrashed()->with(['roles', 'subscription.plan', 'teams']), $input);

        return [
            ...Describe::user($user),
            'timezone'        => $user->timezone,
            'locale'          => $user->locale,
            'subscription_id' => $user->subscription?->ulid,
            'links_total'     => $user->links()->count(),
            'newest_links'    => $user->links()->with(['user', 'domain'])->latest()->limit(10)->get()->map(Describe::link(...)),
            'newest_invoices' => $user->invoices()->with(['subscribable', 'plan'])->latest()->limit(5)->get()->map(Describe::invoice(...)),
            'owns_teams'      => $user->teams->map(fn (Team $team) => ['id' => $team->ulid, 'name' => $team->name]),
            'panel_url'       => $user->trashed() ? null : route('super-admin.users.show', $user),
        ];
    }
}
