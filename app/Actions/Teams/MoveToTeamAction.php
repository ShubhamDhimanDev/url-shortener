<?php

namespace App\Actions\Teams;

use App\Models\Domain;
use App\Models\Link;
use App\Models\LinkTag;
use App\Models\Team;
use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MoveToTeamAction
{
    public function __construct(private readonly ActivityRecorder $activity) {}

    /**
     * Move everything in the user's personal workspace to a team and return the number of links.
     *
     * Domains and tags go along, because a link can only use those of its own workspace.
     * Links made this month count towards the team's monthly limit from then on.
     */
    public function execute(User $user, Team $team): int
    {
        return DB::transaction(function () use ($user, $team) {
            $moved = [];

            foreach ([Link::class, Domain::class, LinkTag::class] as $model) {
                $moved[$model] = $model::where('user_id', $user->id)->whereNull('team_id')->update(['team_id' => $team->id]);
            }

            // The updates above are queries, which the activity log does not see.
            if ($moved[Link::class] || $moved[Domain::class]) {
                $this->activity->record('team.links_moved', sprintf(
                    'Moved %d %s and %d %s to team %s',
                    $moved[Link::class], Str::plural('link', $moved[Link::class]),
                    $moved[Domain::class], Str::plural('domain', $moved[Domain::class]),
                    $team->name,
                ), $team);
            }

            return $moved[Link::class];
        });
    }
}
