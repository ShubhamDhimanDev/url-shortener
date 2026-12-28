<?php

use App\Http\Middleware\EnsureClaudeIsAllowed;
use App\Mcp\Servers\SuperAdminServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| Claude Connector
|--------------------------------------------------------------------------
|
| Super admins add https://<this site>/mcp to Claude as a custom connector.
| Claude finds the sign-in through the OAuth routes and the super admin
| approves it on /oauth/authorize. See docs/claude-connector.md.
|
*/
Route::middleware('throttle:30,1')->group(fn () => Mcp::oauthRoutes());

Mcp::web('/mcp', SuperAdminServer::class)
    ->middleware(['auth:api', EnsureClaudeIsAllowed::class, 'throttle:120,1']);
