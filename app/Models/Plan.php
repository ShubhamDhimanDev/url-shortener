<?php

namespace App\Models;

use App\Services\ActivityRecorder;
use App\Traits\HasUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use HasFactory, HasUlid, SoftDeletes;

    /** Feature keys available for plan features. */
    public const FEATURE_KEYS = [
        'links_per_month',
        'custom_domains_count',
        'domain_whitelist',
        'custom_subdomain',
        'meta_tracking',
        'google_tracking',
        'analytics_level',
        'qrcode',
        'password_protected_links',
        'geo_metrics',
        'bot_detection',
        'spam_detection',
        'team_members_count',
        'link_expiry',
        'bulk_links',
        'campaign_tracking',
    ];

    protected $fillable = [
        'ulid',
        'name',
        'slug',
        'description',
        'price_monthly',
        'price_yearly',
        'currency',
        'is_active',
        'is_public',
        'sort_order',
        'trial_days',
    ];

    protected $casts = [
        'price_monthly' => 'decimal:2',
        'price_yearly'  => 'decimal:2',
        'is_active'     => 'boolean',
        'is_public'     => 'boolean',
        'sort_order'    => 'integer',
        'trial_days'    => 'integer',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    public function features(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    // ─── Scopes ──────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /** The plan that accounts are on when they have not chosen a paid one. */
    public static function free(): ?self
    {
        return static::query()->active()->where('price_monthly', 0)->where('price_yearly', 0)->orderBy('sort_order')->first();
    }

    /** @param  int[]  $planIds  in the order in which the plans are shown */
    public static function reorder(array $planIds): void
    {
        foreach ($planIds as $sortOrder => $planId) {
            static::where('id', $planId)->update(['sort_order' => $sortOrder]);
        }

        app(ActivityRecorder::class)->record('plan.updated', 'Changed the order of the plans');
    }

    public function deleteAsAdmin(): void
    {
        abort_if(
            $this->subscriptions()->whereIn('status', ['active', 'trialing'])->exists(),
            422,
            'Cannot delete a plan with active subscriptions.'
        );

        $this->delete();
    }

    public function isFree(): bool
    {
        return $this->price_monthly == 0 && $this->price_yearly == 0;
    }

    public function feature(string $key): mixed
    {
        return $this->features()->where('feature_key', $key)->value('feature_value');
    }
}
