<?php

namespace App\Mcp\Tools\Errors;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\ErrorReport;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Errors of the app itself, including background jobs that failed. The same error is one item that counts how often it happened. Last seen first, 25 per page. Use get_error for the steps that led to one.')]
#[IsReadOnly]
class ListErrors extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(array_keys(ErrorReport::STATUSES))->description('Leave out for both.'),
            'search' => $schema->string()->description('Part of the message, the type, the file or the page.'),
            'page' => $schema->integer()->min(1),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $filters = $this->validate($input, [
            'status' => ['nullable', Rule::in(array_keys(ErrorReport::STATUSES))],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        return $this->page(ErrorReport::adminFilter($filters)->latest('last_seen_at')->latest('id'), $input, Describe::error(...));
    }
}
