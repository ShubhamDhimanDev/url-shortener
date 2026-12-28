<?php

namespace App\Actions\Teams;

use App\Models\Domain;
use App\Models\Link;
use App\Models\LinkTag;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MoveToTeamAction
{
    /**
     * Move everything in the user's personal workspace to a team and return the number of links.
     *
     * Domains and tags go along, because a link can only use those of its own workspace.
     * Links made this month count towards the team's monthly limit from then on.
     */
    public function execute(User $user, Team $team): int
    {
        return DB::transaction(function () use ($user, $team) {
            foreach ([Domain::class, LinkTag::class] as $model) {
                $model::where('user_id', $user->id)->whereNull('team_id')->update(['team_id' => $team->id]);
            }

            return Link::where('user_id', $user->id)->whereNull('team_id')->update(['team_id' => $team->id]);
        });
    }
}
