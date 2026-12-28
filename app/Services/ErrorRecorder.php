<?php

namespace App\Services;

use App\Models\ErrorReport;
use App\Support\PrivateData;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Database\QueryException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Str;
use Throwable;
use WeakMap;

/**
 * Keeps the app's errors for Super admin > Errors: everything that goes to the log file as an error,
 * and every job that failed. Leaves out what the visitor sent, and takes private data out of messages.
 */
class ErrorRecorder
{
    private const LEVELS = ['error', 'critical', 'alert', 'emergency'];

    /** What a log message may add to explain itself. Anything else could be private. */
    private const CONTEXT = ['error', 'output', 'code', 'status', 'reason'];

    private const MAX_FRAMES = 30;

    /** Laravel tells about one exception in a job up to three times. */
    private WeakMap $recorded;

    private bool $isBusy = false;

    public function __construct()
    {
        $this->recorded = new WeakMap;
    }

    public function logged(MessageLogged $event): void
    {
        if (! in_array($event->level, self::LEVELS, true)) {
            return;
        }

        $exception = $event->context['exception'] ?? null;

        $exception instanceof Throwable
            ? $this->exception($exception)
            : $this->message($event->message, $event->context);
    }

    public function jobFailed(JobFailed $event): void
    {
        $this->exception($event->exception, $event->job, isFinal: true);
    }

    /** The job runs again later, unless jobFailed came first. */
    public function jobStumbled(JobExceptionOccurred $event): void
    {
        $this->exception($event->exception, $event->job);
    }

    private function exception(Throwable $e, ?Job $job = null, bool $isFinal = false): void
    {
        if (isset($this->recorded[$e])) {
            return;
        }

        $this->recorded[$e] = true;

        $this->safely(function () use ($e, $job, $isFinal) {
            $frames   = [['file' => $e->getFile(), 'line' => $e->getLine()], ...$e->getTrace()];
            $location = $this->location($frames);
            $causes   = '';

            for ($cause = $e->getPrevious(), $i = 0; $cause && $i < 3; $cause = $cause->getPrevious(), $i++) {
                $causes .= "\nCaused by " . $cause::class . ': ' . $this->messageOf($cause) . ' at ' . $this->path($cause->getFile()) . ':' . $cause->getLine();
            }

            $this->save(
                type: $e::class,
                message: $this->messageOf($e),
                location: $location,
                happenedIn: $job ? 'Background job ' . $job->resolveName() : $this->currentAction(),
                trace: $this->trace($frames) . $causes,
                isFailedJob: $isFinal,
            );
        });
    }

    private function message(string $message, array $context): void
    {
        $frames = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);

        $this->safely(function () use ($message, $context, $frames) {
            foreach (self::CONTEXT as $key) {
                if (isset($context[$key])) {
                    $message .= "\n{$key}: " . (is_scalar($context[$key]) ? $context[$key] : json_encode($context[$key], JSON_UNESCAPED_SLASHES));
                }
            }

            $this->save('Logged error', $message, $this->location($frames), $this->currentAction(), $this->trace($frames));
        });
    }

    private function save(string $type, string $message, ?string $location, string $happenedIn, string $trace, bool $isFailedJob = false): void
    {
        $message = Str::limit(PrivateData::remove($message), 5000);

        // The message often differs each time, for example by a name in it. So it only counts when the
        // place says too little, because no code of our own was involved.
        $same   = $type . '|' . $location . ($location && $this->isOwnCode($location) ? '' : '|' . preg_replace('/\d+/', '', $message));
        $report = ErrorReport::firstOrNew(['fingerprint' => sha1($same)], ['first_seen_at' => now()]);

        $report->fill([
            'type'         => Str::limit($type, 250),
            'message'      => $message,
            'location'     => $location,
            'happened_in'  => Str::limit(PrivateData::remove($happenedIn), 490),
            'trace'        => Str::limit(PrivateData::remove($trace), 15000),
            'times'        => $report->times + 1,
            'failed_jobs'  => $report->failed_jobs + ($isFailedJob ? 1 : 0),
            'last_seen_at' => now(),
            'solved_at'    => null,
        ])->save();
    }

    /** An error while recording an error, such as a database that is down, must not cause the next one. */
    private function safely(callable $record): void
    {
        if ($this->isBusy) {
            return;
        }

        $this->isBusy = true;

        try {
            $record();
        } catch (Throwable) {
            // The log file still has the original error.
        } finally {
            $this->isBusy = false;
        }
    }

    // ─── What to tell ────────────────────────────────────────────────────────

    private function messageOf(Throwable $e): string
    {
        // Its own message has the values in the query.
        return $e instanceof QueryException
            ? $e->getPrevious()?->getMessage() . "\nQuery: " . $e->getSql()
            : str_replace(base_path() . '/', '', $e->getMessage());
    }

    /** The address pattern instead of the address, which can hold a token. */
    private function currentAction(): string
    {
        if (! app()->runningInConsole() || app()->runningUnitTests()) {
            $route = request()->route();

            return request()->method() . ' ' . ($route ? '/' . ltrim($route->uri(), '/') : '(unknown page)');
        }

        // Only the name, because the rest of the command can hold a password.
        return 'Command ' . ($_SERVER['argv'][1] ?? 'artisan');
    }

    /** The first line of our own code, or else where it was thrown. */
    private function location(array $frames): ?string
    {
        $frames = array_values(array_filter($frames, fn ($frame) => isset($frame['file']) && $frame['file'] !== __FILE__));
        $own    = array_filter($frames, fn ($frame) => $this->isOwnCode($frame['file']));
        $frame  = reset($own) ?: ($frames[0] ?? null);

        return $frame ? Str::limit($this->path($frame['file']) . ':' . $frame['line'], 490) : null;
    }

    /** All steps through our own code, and the last few through packages. Never the arguments. */
    private function trace(array $frames): string
    {
        $lines   = [];
        $package = 0;

        foreach ($frames as $frame) {
            if (! isset($frame['file']) || $frame['file'] === __FILE__ || (! $this->isOwnCode($frame['file']) && ++$package > 5)) {
                continue;
            }

            $call    = isset($frame['function']) ? ' ' . ($frame['class'] ?? '') . ($frame['type'] ?? '') . $frame['function'] . '()' : '';
            $lines[] = $this->path($frame['file']) . ':' . $frame['line'] . str_replace(base_path() . '/', '', $call);
        }

        return implode("\n", array_slice($lines, 0, self::MAX_FRAMES));
    }

    private function isOwnCode(string $file): bool
    {
        return preg_match('#^(app|routes|database|resources|config)/#', $this->path($file)) === 1;
    }

    private function path(string $file): string
    {
        // A page template runs as a compiled file, which ends with the name of the template.
        if (str_contains($file, '/framework/views/') && preg_match('#/\*\*PATH (.+?) ENDPATH\*\*/#', (string) @file_get_contents($file), $match)) {
            $file = $match[1];
        }

        return str_replace(base_path() . '/', '', $file);
    }
}
