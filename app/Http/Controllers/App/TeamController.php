<?php

namespace App\Http\Controllers\App;

use App\Actions\Teams\CreateTeamAction;
use App\Actions\Teams\InviteMemberAction;
use App\Actions\Teams\MoveToTeamAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreTeamRequest;
use App\Http\Requests\App\InviteTeamMemberRequest;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __construct(
        private readonly CreateTeamAction  $createTeam,
        private readonly InviteMemberAction $inviteMember,
        private readonly MoveToTeamAction $moveToTeam,
    ) {}

    // ─── Index ────────────────────────────────────────────────────────────────

    public function index(Request $request): View
    {
        $user = $request->user();

        // Teams the user owns
        $ownedTeams = Team::where('owner_id', $user->id)->withCount('members')->get();

        // Teams the user is a member of (not owner)
        $memberTeams = $user->teamMemberships()
            ->with('team.owner')
            ->get()
            ->filter(fn ($m) => $m->team->owner_id !== $user->id);

        return view('app.teams.index', compact('ownedTeams', 'memberTeams'));
    }

    // ─── Create ───────────────────────────────────────────────────────────────

    public function create(Request $request): View
    {
        $user = $request->user();

        return view('app.teams.create', [
            'isUpgrade' => $this->isUpgrade($user),
            'links'     => $user->links()->whereNull('team_id')->count(),
            'domains'   => $user->domains()->whereNull('team_id')->count(),
        ]);
    }

    public function store(StoreTeamRequest $request): RedirectResponse
    {
        $user = $request->user();
        $move = $request->boolean('move_links') && $this->isUpgrade($user);

        [$team, $moved] = DB::transaction(function () use ($request, $user, $move) {
            $team = $this->createTeam->execute($user, $request->validated());

            return [$team, $move ? $this->moveToTeam->execute($user, $team) : 0];
        });

        $user->switchWorkspace($team);

        return redirect()->route('app.teams.show', $team->ulid)->with('success', $moved
            ? "{$team->name} is ready, with your {$moved} " . Str::plural('link', $moved) . '.'
            : "{$team->name} is ready.");
    }

    /** The first team turns a personal account into a team account; only then can its links move along. */
    private function isUpgrade(User $user): bool
    {
        return $user->teams()->doesntExist();
    }

    // ─── Show ─────────────────────────────────────────────────────────────────

    public function show(Request $request, string $ulid): View
    {
        $user = $request->user();
        $team = Team::where('ulid', $ulid)->firstOrFail();

        $this->authorize('view', $team);

        $members = $team->members()->with('user')->get();

        return view('app.teams.show', compact('team', 'members', 'user'));
    }

    // ─── Settings ────────────────────────────────────────────────────────────

    public function settings(Request $request, string $ulid): View
    {
        $team = Team::where('ulid', $ulid)->firstOrFail();
        $this->authorize('update', $team);

        $members = $team->members()->with('user')->get();

        $invitations = $team->invitations()->latest()->get();

        return view('app.teams.settings', compact('team', 'members', 'invitations'));
    }

    public function update(StoreTeamRequest $request, string $ulid): RedirectResponse
    {
        $team = Team::where('ulid', $ulid)->firstOrFail();
        $this->authorize('update', $team);

        $team->update($request->only(['name', 'description', 'avatar']));

        return back()->with('success', 'Team updated.');
    }

    // ─── Invite member ────────────────────────────────────────────────────────

    public function invite(InviteTeamMemberRequest $request, string $ulid): RedirectResponse
    {
        $team = Team::where('ulid', $ulid)->firstOrFail();
        $this->authorize('update', $team);

        try {
            $this->inviteMember->execute($team, $request->input('email'), $request->input('role') ?? 'member');
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['email' => $e->getMessage()]);
        }

        return back()->with('success', 'Invitation sent! They join when they accept it.');
    }

    public function cancelInvitation(string $ulid, int $id): RedirectResponse
    {
        $team = Team::where('ulid', $ulid)->firstOrFail();
        $this->authorize('update', $team);

        $team->invitations()->findOrFail($id)->delete();

        return back()->with('success', 'Invitation cancelled.');
    }

    // ─── Remove member ────────────────────────────────────────────────────────

    public function removeMember(Request $request, string $ulid, int $memberId): RedirectResponse
    {
        $team = Team::where('ulid', $ulid)->firstOrFail();
        $this->authorize('update', $team);

        $member = TeamMember::where('id', $memberId)->where('team_id', $team->id)->firstOrFail();

        // Cannot remove the owner
        if ($member->role === 'owner') {
            return back()->with('error', 'Cannot remove the team owner.');
        }

        $member->delete();

        return back()->with('success', 'Member removed from team.');
    }

    // ─── Switch active team ───────────────────────────────────────────────────

    public function switchContext(Request $request): RedirectResponse
    {
        $teamId = $request->input('team_id');

        if (! $teamId) {
            $request->user()->switchWorkspace(null);

            return back()->with('success', 'Switched to personal workspace.');
        }

        $user = $request->user();
        $membership = $user->teamMemberships()->where('team_id', $teamId)->first();

        if (! $membership) {
            return back()->with('error', 'You are not a member of that team.');
        }

        $user->switchWorkspace($membership->team);

        return back()->with('success', 'Switched to ' . $membership->team->name . '.');
    }

    // ─── Leave team ───────────────────────────────────────────────────────────

    public function leave(Request $request, string $ulid): RedirectResponse
    {
        $team = Team::where('ulid', $ulid)->firstOrFail();
        $user = $request->user();

        if ($team->owner_id === $user->id) {
            return back()->with('error', 'Team owners cannot leave. Transfer ownership first.');
        }

        TeamMember::where('team_id', $team->id)->where('user_id', $user->id)->first()?->delete();

        if (session('active_team_id') == $team->id) {
            $user->switchWorkspace(null);
        }

        return redirect()->route('app.teams.index')->with('success', 'You have left the team.');
    }
}
