<?php

namespace App\Actions\Users;

use App\Actions\Subscriptions\StartFreePlanAction;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Creates an account on behalf of a super admin, from data that StoreUserRequest's rules accepted.
 */
class CreateUserAction
{
    public function __construct(private readonly StartFreePlanAction $startFreePlan) {}

    public function execute(array $data): User
    {
        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($data['password']),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        if (filled($data['role'] ?? null)) {
            $user->syncRoles([$data['role']]);
        }

        if (! $user->hasRole('super_admin')) {
            $this->startFreePlan->execute($user);
            $user->trySendVerificationEmail();
        }

        return $user;
    }
}
