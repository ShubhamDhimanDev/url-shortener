<?php

namespace App\Mcp\Tools\Billing;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Void an invoice. This cannot be undone. A paid invoice cannot be voided.')]
#[IsDestructive]
class VoidInvoice extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the invoice.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $invoice = $this->find(Invoice::with(['subscribable', 'plan']), $input);
        $invoice->void();

        return Describe::invoice($invoice);
    }
}
