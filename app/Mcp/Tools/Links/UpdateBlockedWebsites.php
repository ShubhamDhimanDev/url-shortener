<?php

namespace App\Mcp\Tools\Links;

use App\Mcp\Tools\AdminTool;
use App\Models\User;
use App\Services\SpamDetectionService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Add websites to or remove them from the blocklist or the allow list. Every link to a website on the blocklist, or to a subdomain of it, stops opening right away. The allow list wins over every block.')]
#[IsDestructive]
class UpdateBlockedWebsites extends AdminTool
{
    public function __construct(private readonly SpamDetectionService $spam) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'list' => $schema->string()->enum(['blocklist', 'allowlist'])->required(),
            'add' => $schema->array()->items($schema->string())->description('Domains such as bad.example.'),
            'remove' => $schema->array()->items($schema->string())->description('Domains as get_blocked_websites shows them.'),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $data = $this->validate($input, [
            'list'     => ['required', 'in:blocklist,allowlist'],
            'add'      => ['required_without:remove', 'array'],
            'add.*'    => ['string', 'max:255'],
            'remove'   => ['array'],
            'remove.*' => ['string', 'max:255'],
        ]);

        $parse    = fn (string $field) => $this->spam->parseWebsites(implode("\n", $data[$field] ?? []));
        $websites = array_diff([...$this->spam->websites($data['list']), ...$parse('add')], $parse('remove'));
        $this->spam->saveWebsites($data['list'], implode("\n", $websites));

        return [$data['list'] => $this->spam->websites($data['list'])];
    }
}
