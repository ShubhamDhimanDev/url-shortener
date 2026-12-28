<?php

namespace App\Mcp\Tools\Tickets;

use App\Actions\Support\AnswerTicketAction;
use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Answer a support ticket, close it, or both. The customer reads the message and gets an email about it, so show the text to the super admin first.')]
#[IsDestructive]
class ReplyToTicket extends AdminTool
{
    public function __construct(private readonly AnswerTicketAction $answerTicket) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the ticket.')->required(),
            'message' => $schema->string()->description('Needed unless you only close the ticket.'),
            'close' => $schema->boolean()->description('Also close the ticket. Default: false.'),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $ticket = $this->find(SupportTicket::with('user'), $input);
        $close  = (bool) ($input['close'] ?? false);
        $data   = $this->validate($input, [
            'message' => [Rule::requiredIf(! $close), 'nullable', 'string', 'max:5000'],
            'close'   => ['boolean'],
        ]);

        $this->answerTicket->reply($ticket, $admin, $data['message'] ?? null, $close);

        return Describe::ticket($ticket);
    }
}
