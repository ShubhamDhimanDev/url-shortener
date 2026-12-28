<?php

namespace App\Mcp\Tools\Tickets;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Support tickets of customers. Those that wait for an answer (open) come first, 25 per page.')]
#[IsReadOnly]
class ListTickets extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(SupportTicket::STATUSES),
            'page' => $schema->integer()->min(1),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $status = $this->validate($input, ['status' => ['nullable', Rule::in(SupportTicket::STATUSES)]])['status'] ?? null;

        return $this->page(SupportTicket::with(['user', 'link'])->adminList($status), $input, Describe::ticket(...));
    }
}
