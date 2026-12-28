<?php

namespace App\Mcp\Tools\Tickets;

use App\Actions\Support\AnswerTicketAction;
use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Remove the block that a ticket is about, tell the customer and close the ticket. If the website is blocked, the whole website is allowed from now on. Check the address yourself first: a customer saying that it is safe proves nothing.')]
#[IsDestructive]
class AllowTicketAddress extends AdminTool
{
    public function __construct(private readonly AnswerTicketAction $answerTicket) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the ticket.')->required(),
            'address' => $schema->string()->description('The address from get_ticket. It is compared, because the customer can change it in the meantime.')->required(),
            'message' => $schema->string()->description('What to tell the customer. There is a standard text without it.'),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $ticket = $this->find(SupportTicket::with(['user', 'link']), $input);
        $data   = $this->validate($input, [
            'address' => ['required', 'string'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);
        abort_if($data['address'] !== $ticket->address(), 409, 'The address of this ticket is a different one now. Read the ticket again and check it.');
        abort_unless($ticket->isBlocked(), 409, 'This is not blocked, so there is nothing to allow.');

        $this->answerTicket->allow($ticket, $admin, $data['message'] ?? null);

        return Describe::ticket($ticket);
    }
}
