<?php

namespace App\Models;

use App\Traits\HasUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Invoice extends Model
{
    use HasFactory, HasUlid;

    public const STATUSES = ['draft', 'open', 'paid', 'void', 'uncollectible'];

    protected $fillable = [
        'ulid',
        'subscribable_type',
        'subscribable_id',
        'subscription_id',
        'plan_id',
        'gateway',
        'gateway_invoice_id',
        'gateway_payment_id',
        'amount',
        'tax',
        'total',
        'currency',
        'status',
        'description',
        'paid_at',
        'due_at',
        'pdf_url',
        'metadata',
    ];

    protected $casts = [
        'amount'   => 'decimal:2',
        'tax'      => 'decimal:2',
        'total'    => 'decimal:2',
        'paid_at'  => 'datetime',
        'due_at'   => 'datetime',
        'metadata' => 'array',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    public function subscribable(): MorphTo
    {
        return $this->morphTo();
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    // ─── Scopes ──────────────────────────────────────────────────────────────

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('subscribable_type', User::class)->where('subscribable_id', $userId);
    }

    public function scopeForTeam($query, int $teamId)
    {
        return $query->where('subscribable_type', Team::class)->where('subscribable_id', $teamId);
    }

    /** The filters of the super admin's invoice list: status, gateway and search. */
    public function scopeAdminFilter($query, array $filters)
    {
        foreach (['status', 'gateway'] as $column) {
            if ($value = $filters[$column] ?? null) {
                $query->where($column, $value);
            }
        }

        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($q) => $q
                ->where('gateway_invoice_id', 'like', "%{$search}%")
                ->orWhere('gateway_payment_id', 'like', "%{$search}%")
                ->orWhere('ulid', $search));
        }
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    public function void(): void
    {
        abort_if($this->status === 'void', 422, 'Invoice is already voided.');
        abort_if($this->status === 'paid', 422, 'Cannot void a paid invoice. Issue a refund instead.');

        $this->update(['status' => 'void']);
    }
}
