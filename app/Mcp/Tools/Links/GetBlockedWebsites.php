<?php

namespace App\Mcp\Tools\Links;

use App\Mcp\Tools\AdminTool;
use App\Models\User;
use App\Services\SpamDetectionService;
use App\Services\ThreatListService;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('The websites that are always blocked, those that are always allowed (this list wins), and when the public list of dangerous websites was last updated.')]
#[IsReadOnly]
class GetBlockedWebsites extends AdminTool
{
    public function __construct(
        private readonly SpamDetectionService $spam,
        private readonly ThreatListService $threats,
    ) {}

    protected function run(array $input, User $admin): array
    {
        return [
            'blocklist'              => $this->spam->websites('blocklist'),
            'allowlist'              => $this->spam->websites('allowlist'),
            'threat_list_updated_at' => $this->threats->updatedAt()?->toIso8601String(),
        ];
    }
}
