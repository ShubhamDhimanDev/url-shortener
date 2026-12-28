<?php

namespace App\Mcp\Tools\Teams;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('One team with its members, newest links and invoices, and total clicks.')]
#[IsReadOnly]
class GetTeam extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the team.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $team = $this->find(Team::withTrashed()->with(['owner', 'members.user', 'subscription.plan']), $input);

        return [
            ...Describe::team($team),
            'members'         => $team->members->map(fn (TeamMember $member) => ['email' => $member->user?->email, 'role' => $member->role]),
            'links_total'     => $team->links()->count(),
            'clicks_total'    => (int) $team->links()->sum('clicks_count'),
            'newest_links'    => $team->links()->with(['user', 'domain'])->latest()->limit(10)->get()->map(Describe::link(...)),
            'newest_invoices' => $team->invoices()->with(['subscribable', 'plan'])->latest()->limit(5)->get()->map(Describe::invoice(...)),
        ];
    }
}
