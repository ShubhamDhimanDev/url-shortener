<?php

namespace App\Listeners\Auth;

use Illuminate\Auth\Events\Login;

/** Opens the workspace the user worked in last. Also runs when a super admin starts or stops impersonating. */
class RestoreWorkspace
{
    public function handle(Login $event): void
    {
        if ($event->guard !== 'web') {
            return;
        }

        $teamId   = $event->user->current_team_id;
        $isMember = $teamId && $event->user->teamMemberships()->where('team_id', $teamId)->whereHas('team')->exists();

        session(['active_team_id' => $isMember ? $teamId : null]);
    }
}
