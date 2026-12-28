<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;

/**
 * Changes an account on behalf of a super admin, from data that UpdateUserRequest's rules accepted.
 */
class UpdateUserAction
{
    public function execute(User $user, array $data): void
    {
        $oldEmail = $user->email;
        $user->update(Arr::only($data, ['name', 'email', 'is_active', 'timezone', 'locale']));

        // The observer marks a changed address as unverified.
        if ($user->email !== $oldEmail) {
            $user->trySendVerificationEmail();
        }

        if (filled($data['password'] ?? null)) {
            $user->update(['password' => Hash::make($data['password'])]);
        }

        if (filled($data['role'] ?? null)) {
            $user->syncRoles([$data['role']]);
        }
    }
}
