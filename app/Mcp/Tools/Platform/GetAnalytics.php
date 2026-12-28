<?php

namespace App\Mcp\Tools\Platform;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Link;
use App\Models\User;
use App\Services\PlatformReportService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Clicks on all links of the site in a period, with the top links and users. Without dates: the last 30 days.')]
#[IsReadOnly]
class GetAnalytics extends AdminTool
{
    public function __construct(private readonly PlatformReportService $report) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'from' => $schema->string()->description('First day, as YYYY-MM-DD.'),
            'to' => $schema->string()->description('Last day, as YYYY-MM-DD.'),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $dates = $this->validate($input, ['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $data  = $this->report->analytics($dates['from'] ?? null, $dates['to'] ?? null);

        return [
            'from'      => $data['from']->toDateString(),
            'to'        => $data['to']->toDateString(),
            'summary'   => $data['summary'],
            'top_links' => $data['topLinks']->map(fn (Link $link) => [...Describe::link($link), 'clicks_in_period' => $link->period_clicks]),
            'top_users' => $data['topUsers']->map(fn (User $user) => [
                'id' => $user->ulid, 'email' => $user->email, 'links' => $user->total_links, 'clicks_in_period' => $user->period_clicks,
            ]),
        ];
    }
}
