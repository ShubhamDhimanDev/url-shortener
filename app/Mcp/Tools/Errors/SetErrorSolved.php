<?php

namespace App\Mcp\Tools\Errors;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\ErrorReport;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Description('Mark an error as solved, or open it again. Only mark it once the fix is live. It opens again by itself when the error comes back.')]
#[IsDestructive(false)]
class SetErrorSolved extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The id of the error.')->required(),
            'solved' => $schema->boolean()->required(),
        ];
    }

    protected function run(array $input, User $admin): array
    {
        $error = $this->find(ErrorReport::query(), $input);
        $error->markSolved($this->validate($input, ['solved' => ['required', 'boolean']])['solved']);

        return Describe::error($error);
    }
}
