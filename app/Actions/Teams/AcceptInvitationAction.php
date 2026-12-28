<?php

namespace App\Actions\Teams;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AcceptInvitationAction
{
    public function execute(TeamInvitation $invitation, User $user): Team
    {
        return DB::transaction(function () use ($invitation, $user) {
            $invitation->team->members()->firstOrCreate(
                ['user_id' => $user->id],
                ['role' => $invitation->role, 'joined_at' => now()],
            );

            // The link was sent to this address only, so opening it proves the address is theirs.
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            $invitation->delete();

            return $invitation->team;
        });
    }
}
