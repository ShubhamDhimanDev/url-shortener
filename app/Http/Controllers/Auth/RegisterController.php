<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Subscriptions\StartFreePlanAction;
use App\Actions\Teams\CreateTeamAction;
use App\Events\Auth\UserRegistered;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function showForm(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request, CreateTeamAction $createTeam, StartFreePlanAction $startFreePlan): RedirectResponse
    {
        $user = User::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => $request->password,    // cast handles hashing
            'is_active' => true,
        ]);

        $startFreePlan->execute($user);

        if ($request->account_type === 'team') {
            // CreateTeamAction creates the Team, TeamMember(owner), and assigns team_owner role
            $createTeam->execute($user, ['name' => $request->team_name]);
        } else {
            $user->assignRole('individual');
        }

        // Fire event → queued WelcomeNotification and admin alert
        UserRegistered::dispatch($user);

        // Trigger email verification send
        $user->sendEmailVerificationNotification();

        Auth::login($user);

        // Someone who came from a team invitation goes back to it.
        return redirect()->intended(route('app.dashboard'));
    }
}
