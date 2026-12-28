<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Subscriptions\StartFreePlanAction;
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

    public function register(RegisterRequest $request, StartFreePlanAction $startFreePlan): RedirectResponse
    {
        $user = User::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => $request->password,    // cast handles hashing
            'is_active' => true,
        ]);

        $startFreePlan->execute($user);

        // Everyone starts on their own. The Teams page has the upgrade to a team.
        $user->assignRole('individual');

        // Fire event → queued WelcomeNotification and admin alert
        UserRegistered::dispatch($user);

        // Trigger email verification send
        $user->trySendVerificationEmail();

        Auth::login($user);

        // Someone who came from a team invitation goes back to it.
        return redirect()->intended(route('app.dashboard'));
    }
}
