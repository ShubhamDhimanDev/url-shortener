<?php

namespace App\Models;

use App\Services\ActivityRecorder;
use App\Traits\HasUlid;
use Illuminate\Database\Eloquent\Model;

/**
 * An error in the app, for the super admin to solve. The same error is one record that counts how
 * often it happened and shows the last time. Written by App\Services\ErrorRecorder.
 */
class ErrorReport extends Model
{
    use HasUlid;

    public const KEEP_DAYS = 90;

    public const MAX_ENTRIES = 500;

    public const STATUSES = ['open' => 'To solve', 'solved' => 'Solved'];

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'times'         => 'integer',
        'failed_jobs'   => 'integer',
        'first_seen_at' => 'datetime',
        'last_seen_at'  => 'datetime',
        'solved_at'     => 'datetime',
    ];

    // ─── Scopes ──────────────────────────────────────────────────────────────

    /** The filters of the super admin's error page: status and search. */
    public function scopeAdminFilter($query, array $filters)
    {
        match ($filters['status'] ?? null) {
            'open'   => $query->whereNull('solved_at'),
            'solved' => $query->whereNotNull('solved_at'),
            default  => null,
        };

        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($q) => $q
                ->where('message', 'like', "%{$search}%")
                ->orWhere('type', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")
                ->orWhere('happened_in', 'like', "%{$search}%"));
        }
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /** A solved error opens again by itself when it comes back. */
    public function markSolved(bool $solved): void
    {
        $this->update(['solved_at' => $solved ? now() : null]);

        app(ActivityRecorder::class)->record(
            $solved ? 'error.solved' : 'error.reopened',
            ($solved ? 'Marked as solved: ' : 'Opened again: ') . $this->shortType() . ($this->location ? " in {$this->location}" : ''),
        );
    }

    public function shortType(): string
    {
        return class_basename($this->type);
    }

    public static function deleteOld(): void
    {
        static::where('last_seen_at', '<', now()->subDays(self::KEEP_DAYS))->delete();

        $newest = static::orderByDesc('last_seen_at')->orderByDesc('id')->limit(self::MAX_ENTRIES)->pluck('id');
        static::whereNotIn('id', $newest)->delete();
    }
}
