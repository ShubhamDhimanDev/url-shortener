<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An invitation that has not been accepted yet. It is deleted once accepted or cancelled.
 * Only a hash of the emailed token is kept.
 */
class TeamInvitation extends Model
{
    public const VALID_HOURS = 48;

    protected $fillable = [
        'team_id',
        'email',
        'role',
        'token_hash',
        'expires_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** The invitation an emailed link opens, or null once it expired, was used or was cancelled. */
    public static function findByToken(string $token): ?self
    {
        return self::query()
            ->where('token_hash', self::hashToken($token))
            ->where('expires_at', '>', now())
            ->whereHas('team', fn ($query) => $query->where('is_active', true))
            ->first();
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function isFor(User $user): bool
    {
        return mb_strtolower($user->email) === $this->email;
    }
}
