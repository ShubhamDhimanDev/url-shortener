<?php

namespace App\Mcp\Tools\Platform;

use App\Mcp\Tools\AdminTool;
use App\Models\Setting;
use App\Models\User;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('All platform settings by group. Passwords and keys are not shown, only whether they are set.')]
#[IsReadOnly]
class ListSettings extends AdminTool
{
    protected function run(array $input, User $admin): array
    {
        return ['settings' => Setting::orderBy('group')->orderBy('key')->get()->map(fn (Setting $setting) => [
            'group' => $setting->group,
            'key'   => $setting->key,
            'type'  => $setting->cast,
            'value' => $setting->isSecret() && filled($setting->value) ? '(set, not shown)' : $setting->value,
        ])->all()];
    }
}
