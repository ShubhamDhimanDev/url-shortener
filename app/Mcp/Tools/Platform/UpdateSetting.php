<?php

namespace App\Mcp\Tools\Platform;

use App\Mcp\Tools\AdminTool;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Save one platform setting. Works right away on the live site. A group and key that do not exist yet are added. Use update_blocked_websites for spam.blocklist and spam.allowlist.')]
#[IsDestructive]
class UpdateSetting extends AdminTool
{
    /** The value may be a password or a key. */
    protected function loggedInput(array $input): array
    {
        return Arr::only($input, ['group', 'key']);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'group' => $schema->string()->description('Such as general, mail, payment, features, limits or spam.')->required(),
            'key' => $schema->string()->required(),
            'value' => $schema->string()->description('The new value as text. Use 1 or 0 for a yes or no setting.')->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $data = $this->validate($input, [
            'group' => ['required', 'string', 'max:255'],
            'key'   => ['required', 'string', 'max:255'],
            'value' => ['present', 'nullable', 'string', 'max:65535'],
        ]);
        abort_if($data['group'] === 'spam' && in_array($data['key'], ['blocklist', 'allowlist'], true), 422, 'Use update_blocked_websites for this list.');

        $setting = Setting::store($data['group'], $data['key'], $data['value']);

        return ['saved' => "{$setting->group}.{$setting->key}"];
    }
}
