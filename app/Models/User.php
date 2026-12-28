<?php

namespace App\Models;

use App\Services\ActivityRecorder;
use App\Traits\HasSubscription;
use App\Traits\HasUlid;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail, OAuthenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, HasUlid, HasSubscription, SoftDeletes;

    /** Roles belong to the website's guard, also in requests from Claude, which use another one. */
    protected string $guard_name = 'web';

    protected $fillable = [
        'ulid',
        'name',
        'email',
        'password',
        'avatar',
        'timezone',
        'locale',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'impersonated_by',
        'last_login_at',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at'     => 'datetime',
        'password'          => 'hashed',
        'is_active'         => 'boolean',
        'two_factor_recovery_codes' => 'array',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class, 'owner_id');
    }

    public function teamMemberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /** The workspace the user worked in last; null is the personal one. */
    public function currentTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'current_team_id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(Link::class);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    // subscriptions(), subscription(), activePlan(), onTrial(), subscribed(),
    // feature(), features() — provided by HasSubscription trait.

    public function invoices(): MorphMany
    {
        return $this->morphMany(Invoice::class, 'subscribable');
    }

    public function paymentMethods(): MorphMany
    {
        return $this->morphMany(PaymentMethod::class, 'subscribable');
    }

    public function linkTags(): HasMany
    {
        return $this->hasMany(LinkTag::class);
    }

    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonated_by');
    }

    // ─── Scopes ──────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForTeam($query, int $teamId)
    {
        return $query->whereHas('teamMemberships', fn ($q) => $q->where('team_id', $teamId));
    }

    /** The filters of the super admin's user list: search, role, status and plan_id. */
    public function scopeAdminFilter($query, array $filters)
    {
        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        if ($role = $filters['role'] ?? null) {
            $query->role($role);
        }

        match ($filters['status'] ?? null) {
            'active'   => $query->whereNull('deleted_at')->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            'deleted'  => $query->onlyTrashed(),
            default    => null,
        };

        if ($planId = $filters['plan_id'] ?? null) {
            $query->whereHas('subscription', fn ($q) => $q->where('plan_id', $planId));
        }
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Send the verification email. A mail server problem is logged instead of breaking the page.
     */
    public function trySendVerificationEmail(): bool
    {
        try {
            $this->sendEmailVerificationNotification();

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Gives the account this role instead of the roles it has. */
    public function changeRole(string $role): void
    {
        $before = $this->getRoleNames()->implode(', ');
        $this->syncRoles([$role]);

        if ($before !== $role) {
            app(ActivityRecorder::class)->record('account.updated', "Changed account {$this->email}", $this, ['role' => [$before, $role]]);
        }
    }

    /** Work in a team, or in the personal workspace, now and after the next sign-in. */
    public function switchWorkspace(?Team $team): void
    {
        session(['active_team_id' => $team?->id]);

        // An impersonating super admin should not change where the customer lands.
        if (! $this->isImpersonating()) {
            $this->currentTeam()->associate($team)->save();
        }
    }

    public function deleteAsAdmin(): void
    {
        abort_if($this->hasRole('super_admin'), 403, 'Cannot delete a super admin.');

        $this->delete();
    }

    /** Checked on every request from Claude, so losing the role or being suspended cuts it off at once. */
    public function canConnectClaude(): bool
    {
        return $this->is_active && $this->hasRole('super_admin');
    }

    public function isImpersonating(): bool
    {
        return session()->has('impersonator_id');
    }
}
