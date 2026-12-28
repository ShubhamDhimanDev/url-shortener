<?php

namespace App\Support;

use App\Models\Plan;
use Illuminate\Support\Collection;

/**
 * The plans as visitors see them. Prices and limits come from the plans table, so the
 * public pages always match what the super admin has set up.
 *
 * Plan features that the product does not act on yet (bulk links, domain whitelist,
 * platform subdomains, analytics level) are left out on purpose.
 */
class PublicPlans
{
    /** Remove this once subscribing goes through a real checkout. */
    public const PAYMENT_NOTE = 'Online payment is not open yet. You will not be asked for a card, and nothing is charged.';

    /**
     * @return Collection<int, array{name: string, slug: string, description: ?string, price: string, amount: float, currency: string, is_free: bool, trial_days: int, features: list<string>}>
     */
    public static function all(): Collection
    {
        return Plan::query()
            ->active()
            ->public()
            ->with('features')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Plan $plan) => [
                'name'        => $plan->name,
                'slug'        => $plan->slug,
                'description' => $plan->description,
                'price'       => self::price($plan),
                'amount'      => (float) $plan->price_monthly,
                'currency'    => $plan->currency,
                'is_free'     => $plan->isFree(),
                'trial_days'  => (int) $plan->trial_days,
                'features'    => self::features($plan),
            ]);
    }

    private static function price(Plan $plan): string
    {
        $symbol = $plan->currency === 'INR' ? '₹' : $plan->currency . ' ';

        return $symbol . number_format((float) $plan->price_monthly);
    }

    /** @return list<string> */
    private static function features(Plan $plan): array
    {
        $values  = $plan->features->pluck('feature_value', 'feature_key');
        $links   = (int) $values->get('links_per_month', 0);
        $domains = (int) $values->get('custom_domains_count', 0);
        $members = (int) $values->get('team_members_count', 0);
        $has     = fn (string $key) => filter_var($values->get($key), FILTER_VALIDATE_BOOLEAN);

        return array_values(array_filter([
            // The quota check treats zero, a negative number and no value as "no limit".
            $links > 0 ? number_format($links) . ' new links per month' : 'Unlimited links',
            match (true) {
                $domains < 0   => 'Unlimited custom domains',
                $domains === 1 => '1 custom domain',
                $domains > 1   => "{$domains} custom domains",
                default        => null,
            },
            match (true) {
                $members < 0 => 'Unlimited team members',
                $members > 0 => "Up to {$members} team members",
                default      => null,
            },
            $has('qrcode') ? 'QR codes in your own colours' : null,
            $has('password_protected_links') ? 'Password-protected links' : null,
            $has('link_expiry') ? 'Link expiry dates' : null,
            $has('meta_tracking') ? 'Meta Pixel on your links' : null,
            $has('google_tracking') ? 'Google tag on your links' : null,
        ]));
    }
}
