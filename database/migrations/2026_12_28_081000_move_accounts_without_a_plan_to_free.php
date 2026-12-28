<?php

use App\Actions\Subscriptions\StartFreePlanAction;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Accounts and teams made before new sign-ups started on the Free plan have no
     * subscription, and so no link limit. Super admins are left out.
     */
    public function up(): void
    {
        $startFreePlan = app(StartFreePlanAction::class);

        User::query()
            ->doesntHave('subscriptions')
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'super_admin'))
            ->chunkById(200, fn ($users) => $users->each(fn (User $user) => $startFreePlan->execute($user)));

        Team::query()
            ->doesntHave('subscriptions')
            ->whereDoesntHave('owner.roles', fn ($query) => $query->where('name', 'super_admin'))
            ->chunkById(200, fn ($teams) => $teams->each(fn (Team $team) => $startFreePlan->execute($team)));
    }

    public function down(): void
    {
        // Nothing to undo: these subscriptions look the same as those of new sign-ups.
    }
};
