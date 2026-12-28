<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Writes to the activity log that super admins see. Changes to records arrive here through
 * ActivityObserver; call record() for anything that the observer cannot see.
 *
 * Never pass passwords, keys or tokens.
 */
class ActivityRecorder
{
    private bool $isPaused = false;

    public function __construct(private readonly ImpersonationService $impersonation) {}

    /**
     * @param  string  $event  an area of ActivityLog::AREAS, a dot and what happened, such as "link.created"
     * @param  array<string, array{0: mixed, 1: mixed}|null>  $changes  old and new value per field, or null to log only that it changed
     * @param  User|null  $causer  who did it when nobody is signed in
     */
    public function record(string $event, string $description, ?Model $subject = null, array $changes = [], ?User $causer = null): void
    {
        if ($this->isPaused) {
            return;
        }

        // A problem with the log must not stop what the person is doing.
        rescue(function () use ($event, $description, $subject, $changes, $causer) {
            $person     = Auth::user() ?? $causer;
            $admin      = $this->impersonation->impersonator();
            $properties = array_filter([
                'changes'      => $changes,
                'signed_in_as' => $admin ? $person?->email : null,
            ]);

            $log = new ActivityLog([
                'event'       => $event,
                'description' => Str::limit($description, 500),
                'properties'  => $properties ?: null,
            ]);
            $log->causer()->associate($admin ?? $person);
            $log->subject()->associate($subject);
            $log->save();
        });
    }

    /**
     * Runs something that is logged in another way.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function pause(callable $callback): mixed
    {
        $this->isPaused = true;

        try {
            return $callback();
        } finally {
            $this->isPaused = false;
        }
    }
}
