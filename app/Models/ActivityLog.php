<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Something that a customer, a super admin, Claude or the app itself did. Written by
 * App\Services\ActivityRecorder and App\Mcp\Tools\AdminTool.
 */
class ActivityLog extends Model
{
    /** A change that Claude made for a super admin. */
    public const CLAUDE = 'claude';

    /** The privacy policy names this number of days. */
    public const KEEP_DAYS = 90;

    /** Keeps the table small on the server when someone makes very many changes. */
    public const MAX_ENTRIES = 50_000;

    /** The first part of "event". */
    public const AREAS = [
        'account' => 'Accounts',
        'team'    => 'Teams',
        'link'    => 'Links',
        'domain'  => 'Domains',
        'ticket'  => 'Support tickets',
        'plan'    => 'Plans',
        'billing' => 'Subscriptions and invoices',
        'setting' => 'Settings',
        'error'   => 'Errors',
        'claude'  => 'Claude connector',
    ];

    public const ACTORS = [
        'customer' => 'Customers',
        'admin'    => 'Super admins',
        'claude'   => 'Claude',
        'app'      => 'Nobody signed in',
    ];

    private const FIELD_NAMES = [
        'is_active'         => 'active',
        'is_public'         => 'public',
        'is_verified'       => 'verified',
        'is_spam_detected'  => 'blocked',
        'short_code'        => 'short link',
        'destination_url'   => 'destination',
        'email_verified_at' => 'email confirmed',
        'ssl_status'        => 'certificate',
        'plan_id'           => 'plan',
    ];

    public const UPDATED_AT = null;

    protected $fillable = ['causer_type', 'causer_id', 'event', 'description', 'properties'];

    protected $casts = ['properties' => 'array'];

    // ─── Relationships ───────────────────────────────────────────────────────

    /** Who did it, also when that account is deleted. */
    public function causer(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /** What it was done to, or null once that is deleted. */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    // ─── Scopes ──────────────────────────────────────────────────────────────

    /** The filters of the super admin's activity page: search, area and by. */
    public function scopeAdminFilter($query, array $filters)
    {
        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($q) => $q
                ->where('description', 'like', "%{$search}%")
                ->orWhere('properties', 'like', "%{$search}%")
                ->orWhereIn('causer_id', User::withTrashed()->select('id')
                    ->where(fn ($user) => $user->where('email', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))));
        }

        if ($area = $filters['area'] ?? null) {
            $query->where(fn ($q) => $q->where('event', $area)->orWhere('event', 'like', "{$area}.%"));
        }

        $superAdmins = fn () => User::withTrashed()->role('super_admin')->select('users.id');

        match ($filters['by'] ?? null) {
            'customer' => $query->whereNotNull('causer_id')->whereNotIn('causer_id', $superAdmins()),
            'admin'    => $query->where('event', '!=', self::CLAUDE)->whereIn('causer_id', $superAdmins()),
            'claude'   => $query->where('event', self::CLAUDE),
            'app'      => $query->whereNull('causer_id'),
            default    => null,
        };
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    public static function deleteOld(): void
    {
        static::where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();

        if ($newestToDelete = static::latest('id')->skip(self::MAX_ENTRIES)->take(1)->value('id')) {
            static::where('id', '<=', $newestToDelete)->delete();
        }
    }

    public function isByClaude(): bool
    {
        return $this->event === self::CLAUDE;
    }

    public function actorName(): string
    {
        return $this->causer?->email ?? match (true) {
            $this->causer_id !== null                 => 'Deleted account',
            $this->event === 'account.sign_in_failed' => 'Unknown person',
            default                                   => 'Automatic',
        };
    }

    /** @return string[] what changed, one line per field */
    public function changeLines(): array
    {
        return collect($this->properties['changes'] ?? [])->map(function (?array $values, string $field) {
            $name = self::FIELD_NAMES[$field] ?? str_replace('_', ' ', $field);

            if ($values === null) {
                return "{$name} changed";
            }

            [$old, $new] = array_map(fn ($value) => match ($value) {
                null, ''    => 'empty',
                true        => 'yes',
                false       => 'no',
                default     => (string) $value,
            }, $values);

            return $values[0] === null ? "{$name}: {$new}" : "{$name}: {$old} → {$new}";
        })->values()->all();
    }

    /** The page in the super admin panel about what was changed. */
    public function subjectUrl(): ?string
    {
        return match (true) {
            $this->subject instanceof User          => route('super-admin.users.show', $this->subject),
            $this->subject instanceof Team          => route('super-admin.teams.show', $this->subject),
            $this->subject instanceof Link          => route('super-admin.links.index', ['search' => $this->subject->short_code]),
            $this->subject instanceof SupportTicket => route('super-admin.tickets.show', $this->subject),
            $this->subject instanceof Subscription  => route('super-admin.subscriptions.show', $this->subject),
            $this->subject instanceof Invoice       => route('super-admin.invoices.show', $this->subject),
            $this->subject instanceof Plan          => route('super-admin.plans.edit', $this->subject),
            default                                 => null,
        };
    }
}
