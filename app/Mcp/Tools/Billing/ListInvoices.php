<?php

namespace App\Mcp\Tools\Billing;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Invoices of users and teams. Newest first, 25 per page.')]
#[IsReadOnly]
class ListInvoices extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(Invoice::STATUSES),
            'gateway' => $schema->string()->description('Such as razorpay.'),
            'search' => $schema->string()->description('An invoice id, or part of an invoice or payment id of the payment gateway.'),
            'page' => $schema->integer()->min(1),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $filters = $this->validate($input, [
            'status'  => ['nullable', Rule::in(Invoice::STATUSES)],
            'gateway' => ['nullable', 'string'],
            'search'  => ['nullable', 'string'],
        ]);

        return $this->page(Invoice::with(['subscribable', 'plan'])->adminFilter($filters)->latest(), $input, Describe::invoice(...));
    }
}
