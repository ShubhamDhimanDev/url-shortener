<?php

namespace App\Actions\Teams;

use App\Events\Teams\MemberInvited;
use App\Models\Team;
use App\Models\TeamInvitation;
use Illuminate\Support\Str;

class InviteMemberAction
{
    /**
     * Invite someone to a team by email. They join when they accept.
     * Inviting the same address again replaces the earlier invitation and its link.
     *
     * @param  string  $role  'admin' or 'member'
     *
     * @throws \InvalidArgumentException when the address already belongs to a member
     */
    public function execute(Team $team, string $email, string $role = 'member'): TeamInvitation
    {
        $email = mb_strtolower(trim($email));

        if ($team->members()->whereHas('user', fn ($query) => $query->where('email', $email))->exists()) {
            throw new \InvalidArgumentException('This person is already in the team.');
        }

        $token = Str::random(64);

        $invitation = $team->invitations()->updateOrCreate(['email' => $email], [
            'role'       => $role,
            'token_hash' => TeamInvitation::hashToken($token),
            'expires_at' => now()->addHours(TeamInvitation::VALID_HOURS),
        ]);

        MemberInvited::dispatch($team, $email, $role, route('invitations.show', $token));

        return $invitation;
    }
}
