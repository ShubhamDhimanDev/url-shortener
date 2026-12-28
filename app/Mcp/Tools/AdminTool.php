<?php

namespace App\Mcp\Tools;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * One thing that a super admin can do, offered to Claude.
 *
 * A tool only translates: the rules and the work are the same classes that the super admin
 * pages use. Mark every tool with IsReadOnly or IsDestructive, because Claude decides from
 * that whether to ask first. Every tool that is not read-only is written to the activity log.
 */
abstract class AdminTool extends Tool
{
    private const PER_PAGE = 25;

    /** @return array<string, mixed> what Claude gets back */
    abstract protected function run(array $input, User $admin): array;

    public function name(): string
    {
        return Str::snake(class_basename($this));
    }

    public function handle(Request $request): Response
    {
        $input = $request->all();

        try {
            // Logged below as one entry, instead of one for each record that it changes.
            $result = app(ActivityRecorder::class)->pause(fn () => $this->run($input, $request->user()));
        } catch (HttpExceptionInterface $e) {
            // A rule of the super admin pages, such as "Cannot delete a super admin."
            return Response::error($e->getMessage());
        }

        if (! $this->isReadOnly()) {
            ActivityLog::create([
                'causer_type' => $request->user()->getMorphClass(),
                'causer_id'   => $request->user()->id,
                'event'       => ActivityLog::CLAUDE,
                'description' => $this->title(),
                'properties'  => $this->loggedInput($input),
            ]);
        }

        return Response::text(json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /** The input as the activity log may show it. */
    protected function loggedInput(array $input): array
    {
        return Arr::except($input, ['password']);
    }

    protected function validate(array $input, array $rules): array
    {
        return Validator::validate($input, $rules);
    }

    /** Finds a record by the id that the other tools return, or tells Claude that there is none. */
    protected function find(Builder $query, array $input): Model
    {
        $id = $this->validate($input, ['id' => ['required', 'string']])['id'];

        return $query->where('ulid', $id)->first()
            ?? abort(404, "There is no such record with the id {$id}. Get the id from the matching list tool.");
    }

    /** One page of a list. */
    protected function page(Builder $query, array $input, callable $describe): array
    {
        $this->validate($input, ['page' => ['integer', 'min:1']]);

        /** @var LengthAwarePaginator $page */
        $page = $query->paginate(self::PER_PAGE, page: $input['page'] ?? 1);

        return [
            'total' => $page->total(),
            'page'  => $page->currentPage(),
            'pages' => $page->lastPage(),
            'items' => $page->getCollection()->map($describe)->all(),
        ];
    }

    private function isReadOnly(): bool
    {
        return $this->annotations()['readOnlyHint'] ?? false;
    }
}
