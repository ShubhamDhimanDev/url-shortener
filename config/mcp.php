<?php

/*
|--------------------------------------------------------------------------
| Claude Connector
|--------------------------------------------------------------------------
|
| Overrides for the laravel/mcp package. See docs/claude-connector.md.
|
*/

return [

    // Apps may only register if they send the sign-in back to one of these:
    // the Claude apps, or Claude Code on the super admin's own computer.
    'redirect_domains' => [
        'https://claude.ai/api/mcp/',
        'http://localhost',
        'http://127.0.0.1',
    ],

];
