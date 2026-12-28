<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets Claude in only while the person who connected it is an active super admin.
 */
class EnsureClaudeIsAllowed
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()->canConnectClaude(), 403, 'Only a super admin can connect Claude to this site.');

        return $next($request);
    }
}
