<?php

namespace App\Observers;

use App\Models\Domain;
use App\Models\Invoice;
use App\Models\Link;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Writes changes to the records below to the activity log, wherever in the app they are made.
 * Changes made with a query, such as Link::where(...)->update(...), do not come through here.
 */
class ActivityObserver
{
    /**
     * The fields whose changes are logged: true with the old and new value, false with only the name.
     * Other fields are left out on purpose, such as click counters and tokens.
     */
    private const FIELDS = [
        User::class => [
            'email' => true, 'is_active' => true, 'name' => false, 'password' => false, 'avatar' => false,
            'timezone' => false, 'locale' => false, 'email_verified_at' => false,
        ],
        Team::class => ['name' => true, 'is_active' => true, 'description' => false, 'avatar' => false],
        Link::class => [
            'destination_url' => true, 'short_code' => true, 'is_active' => true, 'is_spam_detected' => true, 'expires_at' => true,
            'domain_id' => false, 'title' => false, 'password' => false, 'seo_title' => false, 'description' => false, 'og_image' => false,
            'has_public_page' => false, 'page_summary' => false, 'questions' => false, 'is_bot_protection_enabled' => false,
            'utm_source' => false, 'utm_medium' => false, 'utm_campaign' => false, 'utm_term' => false, 'utm_content' => false,
            'meta_pixel_id' => false, 'google_tag_id' => false,
        ],
        Domain::class       => ['is_verified' => true, 'is_active' => true, 'ssl_status' => true],
        Subscription::class => ['plan_id' => true, 'status' => true, 'current_period_start' => true, 'current_period_end' => true, 'ends_at' => true],
        Invoice::class      => ['status' => true],
        Plan::class         => [
            'name' => true, 'price_monthly' => true, 'price_yearly' => true, 'currency' => true, 'trial_days' => true,
            'is_active' => true, 'is_public' => true, 'description' => false,
        ],
        Setting::class => ['value' => true],
    ];

    private const AREAS = [
        User::class   => 'account', Team::class => 'team', Link::class => 'link', Domain::class => 'domain', Plan::class => 'plan',
        Setting::class => 'setting', Subscription::class => 'billing', Invoice::class => 'billing', SupportTicket::class => 'ticket',
    ];

    public function __construct(private readonly ActivityRecorder $recorder) {}

    /** @return class-string<Model>[] */
    public static function models(): array
    {
        return [...array_keys(self::AREAS), TeamMember::class, TeamInvitation::class, SupportTicketMessage::class];
    }

    public function created(Model $record): void
    {
        match (true) {
            $record instanceof TeamMember           => $this->joined($record),
            $record instanceof TeamInvitation       => $this->invited($record),
            $record instanceof SupportTicketMessage => $this->wrote($record),
            // Every new account and team starts on the Free plan by itself.
            $record instanceof Subscription && $record->gateway === 'none' => null,
            $record instanceof Link    => $this->log($record, 'created', ['destination_url' => [null, $this->value($record, 'destination_url', $record->destination_url)]]),
            $record instanceof Setting => $this->log($record, 'created', ['value' => $record->isSecret() ? null : [null, $this->value($record, 'value', $record->value)]]),
            default => $this->log($record, 'created'),
        };
    }

    public function updated(Model $record): void
    {
        if ($record instanceof TeamInvitation) {
            $this->invited($record);

            return;
        }

        if ($record instanceof SupportTicket) {
            // The other statuses follow from the replies, which are logged themselves.
            if ($record->wasChanged('status') && $record->status === SupportTicket::CLOSED) {
                $this->log($record, 'closed');
            }

            return;
        }

        $changes = [];

        foreach (self::FIELDS[$record::class] ?? [] as $field => $withValues) {
            if ($record->wasChanged($field)) {
                $changes[$field] = $withValues && ! ($record instanceof Setting && $record->isSecret())
                    ? [$this->value($record, $field, $record->getOriginal($field)), $this->value($record, $field, $record->getAttribute($field))]
                    : null;
            }
        }

        if ($changes !== []) {
            $this->log($record, 'updated', $changes);
        }
    }

    public function deleted(Model $record): void
    {
        match (true) {
            $record instanceof TeamMember     => $this->left($record),
            // Accepting an invitation deletes it too, and that is logged as joining.
            $record instanceof TeamInvitation => null,
            default                           => $this->log($record, 'deleted'),
        };
    }

    public function restored(Model $record): void
    {
        $this->log($record, 'restored');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function log(Model $record, string $action, array $changes = []): void
    {
        $verb = $action === 'updated' ? 'Changed' : ucfirst($action);

        $this->recorder->record(
            self::AREAS[$record::class] . ".{$action}",
            "{$verb} {$this->name($record)}",
            $record,
            $changes,
            // Someone who signs up, resets a password or deletes their account is not signed in at that moment.
            match (true) {
                $record instanceof User => $record,
                $record instanceof Team => $record->owner,
                default                 => null,
            },
        );
    }

    private function name(Model $record): string
    {
        return match ($record::class) {
            User::class          => "account {$record->email}",
            Team::class          => "team {$record->name}",
            Link::class          => "link /{$record->short_code}",
            Domain::class        => "domain {$record->domain}",
            Plan::class          => "plan {$record->name}",
            Setting::class       => "setting {$record->group}.{$record->key}",
            Invoice::class       => "invoice {$record->ulid}",
            SupportTicket::class => "ticket \"{$record->subject}\"",
            Subscription::class  => 'subscription of ' . ($record->subscribable?->email ?? $record->subscribable?->name ?? 'a deleted account')
                . " to {$this->value($record, 'plan_id', $record->plan_id)}",
        };
    }

    private function value(Model $record, string $field, mixed $value): mixed
    {
        return match (true) {
            $value === null || is_bool($value) || is_int($value) => $field === 'plan_id' ? (Plan::withTrashed()->find($value)?->name ?? 'no plan') : $value,
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i'),
            // The rest of an address can hold a password or a token.
            $field === 'destination_url' => Str::limit(preg_replace(['#^(https?://)[^/?\#]*@#i', '/[?\#].*$/s'], ['$1', '?…'], $value), 200),
            default => Str::limit((string) $value, 200),
        };
    }

    private function joined(TeamMember $member): void
    {
        // The owner is added along with the team.
        if ($member->role !== 'owner') {
            $this->recorder->record('team.joined', "Joined team {$member->team?->name} as {$member->role}", $member->team, causer: $member->user);
        }
    }

    private function left(TeamMember $member): void
    {
        $isOwnChoice = Auth::id() === $member->user_id;

        $this->recorder->record(
            $isOwnChoice ? 'team.left' : 'team.member_removed',
            $isOwnChoice ? "Left team {$member->team?->name}" : 'Removed ' . ($member->user?->email ?? 'a deleted account') . " from team {$member->team?->name}",
            $member->team,
        );
    }

    /** Without the invited address, because that person has no account here yet. */
    private function invited(TeamInvitation $invitation): void
    {
        $this->recorder->record('team.invited', "Invited someone to team {$invitation->team?->name} as {$invitation->role}", $invitation->team);
    }

    private function wrote(SupportTicketMessage $message): void
    {
        $ticket = SupportTicket::find($message->support_ticket_id);

        // The first message is part of opening the ticket.
        if ($ticket && ($message->is_staff || $ticket->messages()->count() > 1)) {
            $this->recorder->record('ticket.replied', "Replied to {$this->name($ticket)}", $ticket);
        }
    }
}
