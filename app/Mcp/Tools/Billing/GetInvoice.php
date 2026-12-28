<?php

namespace App\Mcp\Tools\Billing;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('One invoice, and its page in the super admin panel.')]
#[IsReadOnly]
class GetInvoice extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the invoice.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $invoice = $this->find(Invoice::with(['subscribable', 'plan', 'subscription']), $input);

        return [
            ...Describe::invoice($invoice),
            'subscription_id' => $invoice->subscription?->ulid,
            'panel_url'       => route('super-admin.invoices.show', $invoice),
        ];
    }
}
