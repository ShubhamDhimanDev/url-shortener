<?php

namespace App\Mcp\Tools\Errors;

use App\Mcp\Describe;
use App\Mcp\Tools\AdminTool;
use App\Models\ErrorReport;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('One error with the steps through the code that led to it, newest first. File paths are those of the site\'s repository. Private data was replaced with [hidden], [email] or [ip].')]
#[IsReadOnly]
class GetError extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->string()->description('The id of the error.')->required()];
    }

    protected function run(array $input, User $admin): array
    {
        $error = $this->find(ErrorReport::query(), $input);

        return Describe::error($error) + ['steps' => explode("\n", $error->trace), 'panel_url' => route('super-admin.errors.show', $error)];
    }
}
