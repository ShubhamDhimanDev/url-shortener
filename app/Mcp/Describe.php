<?php

namespace App\Mcp;

use App\Models\ActivityLog;
use App\Models\ErrorReport;
use App\Models\Invoice;
use App\Models\Link;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\Team;
use App\Models\User;

/**
 * What Claude gets to see of each record. Ids are always the public ones (ulid).
 */
class Describe
{
    public static function activity(ActivityLog $entry): array
    {
        return [
            'at'      => $entry->created_at?->toIso8601String(),
            'by'      => $entry->actorName() . ($entry->isByClaude() ? ' through Claude' : ''),
            'what'    => $entry->description,
            // A super admin who was signed in as this customer.
            'signed_in_as' => $entry->properties['signed_in_as'] ?? null,
            'details' => $entry->isByClaude() ? $entry->properties : $entry->changeLines(),
        ];
    }

    public static function error(ErrorReport $error): array
    {
        return [
            'id'            => $error->ulid,
            'type'          => $error->type,
            'message'       => $error->message,
            'location'      => $error->location,
            'happened_in'   => $error->happened_in,
            'times'         => $error->times,
            // Background jobs that were given up. The others were tried again.
            'failed_jobs'   => $error->failed_jobs,
            'first_seen_at' => $error->first_seen_at?->toIso8601String(),
            'last_seen_at'  => $error->last_seen_at?->toIso8601String(),
            'solved_at'     => $error->solved_at?->toIso8601String(),
        ];
    }

    public static function user(User $user): array
    {
        return [
            'id'             => $user->ulid,
            'name'           => $user->name,
            'email'          => $user->email,
            'email_verified' => $user->email_verified_at !== null,
            'role'           => $user->roles->pluck('name')->implode(', '),
            'is_active'      => $user->is_active,
            'plan'           => $user->subscription?->plan?->name,
            'last_login_at'  => $user->last_login_at?->toIso8601String(),
            'created_at'     => $user->created_at?->toIso8601String(),
            'deleted_at'     => $user->deleted_at?->toIso8601String(),
        ];
    }

    public static function team(Team $team): array
    {
        return [
            'id'          => $team->ulid,
            'name'        => $team->name,
            'slug'        => $team->slug,
            'description' => $team->description,
            'owner'       => $team->owner?->email,
            'is_active'   => $team->is_active,
            'plan'        => $team->subscription?->plan?->name,
            'created_at'  => $team->created_at?->toIso8601String(),
            'deleted_at'  => $team->deleted_at?->toIso8601String(),
        ];
    }

    public static function link(Link $link): array
    {
        return [
            'id'               => $link->ulid,
            'short_url'        => $link->short_url,
            'destination_url'  => $link->destination_url,
            'title'            => $link->title,
            'owner'            => $link->user?->email,
            'is_active'        => $link->is_active,
            // Marked by an admin, or on a blocked website. set_link_blocked only changes the mark.
            'marked_as_blocked' => $link->is_spam_detected,
            'opens'            => ! $link->isBlocked() && $link->isAccessible(),
            'clicks'           => $link->clicks_count,
            'expires_at'       => $link->expires_at?->toIso8601String(),
            'created_at'       => $link->created_at?->toIso8601String(),
        ];
    }

    public static function ticket(SupportTicket $ticket): array
    {
        return [
            'id'         => $ticket->ulid,
            'subject'    => $ticket->subject,
            'topic'      => SupportTicket::TOPICS[$ticket->topic] ?? $ticket->topic,
            'status'     => $ticket->status,
            'customer'   => $ticket->user?->email,
            'address'    => $ticket->address(),
            'is_blocked' => $ticket->isBlocked(),
            'created_at' => $ticket->created_at?->toIso8601String(),
            'updated_at' => $ticket->updated_at?->toIso8601String(),
        ];
    }

    public static function plan(Plan $plan): array
    {
        return [
            'id'            => $plan->ulid,
            'name'          => $plan->name,
            'description'   => $plan->description,
            'price_monthly' => $plan->price_monthly,
            'price_yearly'  => $plan->price_yearly,
            'currency'      => $plan->currency,
            'trial_days'    => $plan->trial_days,
            'is_active'     => $plan->is_active,
            'is_public'     => $plan->is_public,
            'features'      => (object) $plan->features->pluck('feature_value', 'feature_key')->all(),
            'deleted_at'    => $plan->deleted_at?->toIso8601String(),
        ];
    }

    public static function subscription(Subscription $subscription): array
    {
        return [
            'id'                      => $subscription->ulid,
            'customer'                => self::customer($subscription->subscribable),
            'plan'                    => $subscription->plan?->name,
            'plan_id'                 => $subscription->plan?->ulid,
            'status'                  => $subscription->status,
            'gateway'                 => $subscription->gateway,
            'gateway_subscription_id' => $subscription->gateway_subscription_id,
            'trial_ends_at'           => $subscription->trial_ends_at?->toIso8601String(),
            'current_period_start'    => $subscription->current_period_start?->toIso8601String(),
            'current_period_end'      => $subscription->current_period_end?->toIso8601String(),
            'cancelled_at'            => $subscription->cancelled_at?->toIso8601String(),
            'ends_at'                 => $subscription->ends_at?->toIso8601String(),
            'deleted_at'              => $subscription->deleted_at?->toIso8601String(),
        ];
    }

    public static function invoice(Invoice $invoice): array
    {
        return [
            'id'                 => $invoice->ulid,
            'customer'           => self::customer($invoice->subscribable),
            'plan'               => $invoice->plan?->name,
            'status'             => $invoice->status,
            'amount'             => $invoice->amount,
            'tax'                => $invoice->tax,
            'total'              => $invoice->total,
            'currency'           => $invoice->currency,
            'gateway'            => $invoice->gateway,
            'gateway_invoice_id' => $invoice->gateway_invoice_id,
            'gateway_payment_id' => $invoice->gateway_payment_id,
            'description'        => $invoice->description,
            'paid_at'            => $invoice->paid_at?->toIso8601String(),
            'due_at'             => $invoice->due_at?->toIso8601String(),
            'created_at'         => $invoice->created_at?->toIso8601String(),
        ];
    }

    private static function customer(User|Team|null $customer): ?string
    {
        return $customer instanceof Team ? "Team {$customer->name}" : $customer?->email;
    }
}
