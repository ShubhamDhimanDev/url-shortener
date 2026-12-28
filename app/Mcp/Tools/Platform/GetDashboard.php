<?php

namespace App\Mcp\Tools\Platform;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\PlatformReportService;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('The numbers on the super admin dashboard: users, links, clicks today, monthly revenue, new users and clicks per day for 30 days, and the newest users.')]
#[IsReadOnly]
class GetDashboard extends AdminTool
{
    public function __construct(private readonly PlatformReportService $report) {}

    protected function run(array $input, User $admin): array
    {
        $data = $this->report->dashboard();

        return [
            'users_including_deleted'       => $data['totalUsers'],
            'users'                         => $data['activeUsers'],
            'links_including_deleted'       => $data['totalLinks'],
            'clicks_today'                  => $data['clicksToday'],
            'monthly_recurring_revenue'     => $data['mrr'],
            'revenue_this_month'            => (float) $data['revenueThisMonth'],
            'running_subscriptions_by_plan' => $data['subscriptionsByPlan'],
            'open_tickets'                  => SupportTicket::where('status', SupportTicket::OPEN)->count(),
            'new_users_per_day'             => $data['signupChart'],
            'clicks_per_day'                => $data['clicksChart'],
            'newest_users'                  => $data['recentUsers']->map(Describe::user(...)),
        ];
    }
}
