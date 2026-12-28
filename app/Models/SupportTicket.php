<?php

namespace App\Models;

use App\Services\SpamDetectionService;
use App\Traits\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A question or a request for review that a customer sends to the super admins.
 */
class SupportTicket extends Model
{
    use HasUlid;

    public const TOPICS = [
        'blocked'  => 'A link or website is blocked by mistake',
        'question' => 'Question about the product',
        'account'  => 'Help with my account',
        'other'    => 'Something else',
    ];

    /** The super admins have to answer. */
    public const OPEN = 'open';

    /** The customer has an answer and can still reply. */
    public const ANSWERED = 'answered';

    public const CLOSED = 'closed';

    public const STATUSES = [self::OPEN, self::ANSWERED, self::CLOSED];

    protected $fillable = ['ulid', 'user_id', 'link_id', 'topic', 'subject', 'url', 'status'];

    // ─── Relationships ───────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class)->oldest('id');
    }

    // ─── Scopes ──────────────────────────────────────────────────────────────

    /** The super admin's ticket list. Tickets that wait for an answer come first. */
    public function scopeAdminList($query, ?string $status = null)
    {
        $query->when(in_array($status, self::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [self::OPEN])
            ->latest('updated_at');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /** The address to review: where the link goes now, or the website the customer named. */
    public function address(): ?string
    {
        return $this->link?->destination_url ?? $this->url;
    }

    public function isWebsiteBlocked(): bool
    {
        return $this->address() !== null
            && app(SpamDetectionService::class)->isBlocklistedDestination($this->address());
    }

    /** Whether there is a block that "Allow" would lift. */
    public function isBlocked(): bool
    {
        return $this->link?->is_spam_detected || $this->isWebsiteBlocked();
    }

    public function addMessage(User $author, string $body, bool $isStaff, string $status): SupportTicketMessage
    {
        $message = $this->messages()->create(['user_id' => $author->id, 'body' => $body, 'is_staff' => $isStaff]);

        $this->status = $status;
        $this->updateTimestamps(); // also when the status stays the same
        $this->save();

        return $message;
    }
}
