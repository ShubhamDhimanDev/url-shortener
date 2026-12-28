<?php

namespace App\Http\Controllers;

use App\Actions\Teams\AcceptInvitationAction;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The pages behind the link in a team invitation email. Opening the link only shows the
 * invitation, because mail scanners open links too; joining takes a button press.
 */
class InvitationController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $invitation = TeamInvitation::findByToken($token);

        if (! $invitation) {
            return $this->unavailable();
        }

        // Signing in or creating an account leads back here.
        if (! $request->user()) {
            redirect()->setIntendedUrl($request->url());
        }

        return response()->view('invitations.show', [
            'invitation' => $invitation,
            'token'      => $token,
            'user'       => $request->user(),
            'hasAccount' => User::where('email', $invitation->email)->exists(),
        ])->header('Referrer-Policy', 'no-referrer');
    }

    public function accept(Request $request, string $token, AcceptInvitationAction $acceptInvitation): RedirectResponse
    {
        $invitation = TeamInvitation::findByToken($token);

        // The page explains what is wrong in both cases.
        if (! $invitation?->isFor($request->user())) {
            return redirect()->route('invitations.show', $token);
        }

        $team = $acceptInvitation->execute($invitation, $request->user());

        session(['active_team_id' => $team->id]);

        return redirect()->route('app.teams.show', $team->ulid)
            ->with('success', "You are now in {$team->name}.");
    }

    public function unavailable(): Response
    {
        return response()->view('invitations.unavailable', status: 410);
    }
}
