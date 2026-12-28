<?php

namespace App\Mcp\Tools\Links;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Link;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Find short links of all customers. Newest first, 25 per page.')]
#[IsReadOnly]
class ListLinks extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('A short link or its code, part of the destination, or part of the owner\'s email address.'),
            'status' => $schema->string()->enum(['blocked'])->description('Only links that an admin marked as blocked.'),
            'page' => $schema->integer()->min(1),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $filters = $this->validate($input, [
            'search' => ['nullable', 'string'],
            'status' => ['nullable', 'in:blocked'],
        ]);

        return $this->page(Link::with(['user', 'domain'])->adminFilter($filters)->latest(), $input, Describe::link(...));
    }
}
