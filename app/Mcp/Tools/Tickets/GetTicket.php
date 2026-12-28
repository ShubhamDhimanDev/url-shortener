<?php

namespace App\Mcp\Tools\Tickets;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('One support ticket with all its messages.')]
#[IsReadOnly]
class GetTicket extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the ticket.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $ticket = $this->find(SupportTicket::with(['user', 'link.domain', 'messages.user']), $input);

        return [
            ...Describe::ticket($ticket),
            'link'     => $ticket->link ? Describe::link($ticket->link) : null,
            'messages' => $ticket->messages->map(fn (SupportTicketMessage $message) => [
                'from'    => $message->is_staff ? 'super admin' : 'customer',
                'text'    => $message->body,
                'sent_at' => $message->created_at?->toIso8601String(),
            ]),
        ];
    }
}
