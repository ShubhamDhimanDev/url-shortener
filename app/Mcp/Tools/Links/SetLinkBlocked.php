<?php

namespace App\Mcp\Tools\Links;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\Link;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Block one short link so that it stops opening, or remove that block. A link on a blocked website stays blocked: see get_blocked_websites.')]
#[IsDestructive]
class SetLinkBlocked extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the link.')->required(),
            'blocked' => $schema->boolean()->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $link = $this->find(Link::with(['user', 'domain']), $input);
        $link->update(['is_spam_detected' => $this->validate($input, ['blocked' => ['required', 'boolean']])['blocked']]);

        return Describe::link($link);
    }
}
