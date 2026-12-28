<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Link;
use App\Models\LinkClick;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The numbers on the super admin's dashboard and analytics page.
 */
class PlatformReportService
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function dashboard(): array
    {
        $today = Carbon::today();

        // ── Headline stats ────────────────────────────────────────────────
        $totalUsers    = User::withTrashed()->count();
        $activeUsers   = User::count();
        $totalLinks    = Link::withTrashed()->count();
        $clicksToday   = LinkClick::whereDate('clicked_at', $today)->where('is_bot', false)->count();

        // Monthly Recurring Revenue — sum of active/trialing subscription plan prices
        $mrr = Subscription::whereIn('status', ['active', 'trialing'])
            ->with('plan')
            ->get()
            ->sum(fn ($sub) => (float) ($sub->plan?->price_monthly ?? 0));

        // ── New signups last 30 days (chart data) ─────────────────────────
        $signups = User::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as count')
            )
            ->where('created_at', '>=', Carbon::now()->subDays(29))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        // Fill zeros for missing days
        $signupChart = collect();
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->toDateString();
            $signupChart->put($date, $signups->get($date, 0));
        }

        // ── Clicks last 30 days ───────────────────────────────────────────
        $clicksChart = collect();
        $clicksByDate = LinkClick::select(
                DB::raw('DATE(clicked_at) as date'),
                DB::raw('COUNT(*) as count')
            )
            ->where('is_bot', false)
            ->where('clicked_at', '>=', Carbon::now()->subDays(29))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->toDateString();
            $clicksChart->put($date, $clicksByDate->get($date, 0));
        }

        // ── Recent signups ────────────────────────────────────────────────
        $recentUsers = User::with('roles')
            ->latest()
            ->limit(5)
            ->get();

        // ── Active subscriptions by plan ──────────────────────────────────
        $subscriptionsByPlan = Subscription::whereIn('status', ['active', 'trialing'])
            ->with('plan')
            ->get()
            ->groupBy(fn ($s) => $s->plan?->name ?? 'Unknown')
            ->map->count();

        // ── Revenue this month ────────────────────────────────────────────
        $revenueThisMonth = Invoice::paid()
            ->whereMonth('paid_at', $today->month)
            ->whereYear('paid_at', $today->year)
            ->sum('total');

        return compact(
            'totalUsers', 'activeUsers', 'totalLinks', 'clicksToday',
            'mrr', 'signupChart', 'clicksChart', 'recentUsers',
            'subscriptionsByPlan', 'revenueThisMonth'
        );
    }

    /** Both dates are optional. The default is the last 30 days. */
    public function analytics(?string $from, ?string $to): array
    {
        $from = $from ? Carbon::parse($from)->startOfDay() : Carbon::now()->subDays(29)->startOfDay();
        $to   = $to ? Carbon::parse($to)->endOfDay() : Carbon::now()->endOfDay();

        // Platform-wide aggregated stats
        $summary = $this->analytics->getPlatformSummary($from, $to);

        // Top 10 links by clicks in the period
        $topLinks = Link::withoutTrashed()
            ->with('user')
            ->withCount(['clicks as period_clicks' => function ($q) use ($from, $to) {
                $q->whereBetween('clicked_at', [$from, $to])->where('is_bot', false);
            }])
            ->orderByDesc('period_clicks')
            ->limit(10)
            ->get();

        // Top 10 users by clicks generated in the period
        $topUsers = User::withoutTrashed()
            ->with('roles')
            ->withCount(['links as total_links'])
            ->addSelect([
                'period_clicks' => LinkClick::selectRaw('COUNT(*)')
                    ->whereColumn('link_clicks.link_id', 'links.id')
                    ->join('links', 'links.user_id', '=', 'users.id')
                    ->whereBetween('link_clicks.clicked_at', [$from, $to])
                    ->where('link_clicks.is_bot', false)
                    ->limit(1),
            ])
            ->orderByDesc('total_links')
            ->limit(10)
            ->get();

        return compact('summary', 'topLinks', 'topUsers', 'from', 'to');
    }
}
