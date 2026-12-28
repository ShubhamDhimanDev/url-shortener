<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('app.dashboard');
        }

        return view('auth.verify-email');
    }

    /**
     * Mark the authenticated user's email address as verified.
     *
     * Uses Laravel's signed-URL EmailVerificationRequest which handles
     * the id/hash validation and rate-limiting automatically.
     */
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('app.dashboard');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->route('app.dashboard')->with('success', 'Your email address is verified.');
    }

    /**
     * Resend the email verification notification.
     * Rate-limited to 1 request per minute per user.
     */
    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('app.dashboard');
        }

        return $this->sendLink($request->user());
    }

    /**
     * Correct a mistyped address before it is verified, and send the link there.
     */
    public function changeEmail(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('app.dashboard');
        }

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->update($data);

        return $this->sendLink($user);
    }

    private function sendLink(User $user): RedirectResponse
    {
        $redirect = redirect()->route('verification.notice');

        return $user->trySendVerificationEmail()
            ? $redirect->with('status', "We sent a new link to {$user->email}.")
            : $redirect->with('error', 'We could not send the email. Try again later, or write to ' . config('site.contact_email') . '.');
    }
}
