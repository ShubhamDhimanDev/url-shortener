<?php

namespace App\Mcp\Tools\Platform;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('The activity log: what customers, super admins, Claude and the app itself did in the last ' . ActivityLog::KEEP_DAYS . ' days, such as sign-ins and changes to links, accounts, plans and settings. Newest first, 25 per page.')]
#[IsReadOnly]
class ListActivity extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part of a person\'s name or email address, a short link\'s code, or other text in the entry.'),
            'area' => $schema->string()->enum(array_keys(ActivityLog::AREAS)),
            'by' => $schema->string()->enum(array_keys(ActivityLog::ACTORS))->description('Who did it. "app" is for entries without a signed-in person, such as automatic changes and failed sign-ins.'),
            'page' => $schema->integer()->min(1),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $filters = $this->validate($input, [
            'search' => ['nullable', 'string', 'max:255'],
            'area'   => ['nullable', Rule::in(array_keys(ActivityLog::AREAS))],
            'by'     => ['nullable', Rule::in(array_keys(ActivityLog::ACTORS))],
        ]);

        return $this->page(ActivityLog::with('causer')->adminFilter($filters)->latest('id'), $input, Describe::activity(...));
    }
}
