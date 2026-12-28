<?php

use App\Models\ActivityLog;
use App\Models\Link;
use App\Models\Plan;
use App\Models\SupportTicket;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Support\TicketAnsweredNotification;
use App\Services\ClaudeConnectionService;
use App\Services\SpamDetectionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\Passport;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

const CLAUDE_CALLBACK = 'https://claude.ai/api/mcp/auth_callback';

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $key = openssl_pkey_new(['private_key_bits' => 2048]);
    openssl_pkey_export($key, $private);
    config(['passport.private_key' => $private, 'passport.public_key' => openssl_pkey_get_details($key)['key']]);

    $this->customer = User::factory()->create(['is_active' => true])->assignRole('individual');
    $this->admin    = User::factory()->create(['is_active' => true])->assignRole('super_admin');

    /** Registers and signs in as Claude does, and returns the token response. */
    $this->connect = function (User $user) {
        $clientId = $this->postJson('/oauth/register', [
            'client_name' => 'Claude', 'redirect_uris' => [CLAUDE_CALLBACK], 'token_endpoint_auth_method' => 'none',
        ])->assertCreated()->json('client_id');

        $verifier = str_repeat('v', 64);
        $query    = http_build_query([
            'response_type' => 'code', 'client_id' => $clientId, 'redirect_uri' => CLAUDE_CALLBACK, 'state' => 'abc', 'scope' => 'mcp:use',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='), 'code_challenge_method' => 'S256',
        ]);

        $this->actingAs($user, 'web')->get("/oauth/authorize?{$query}")
            ->assertOk()->assertSee('Connect Claude?')->assertSee('claude.ai')->assertSee($user->email)
            ->assertHeader('X-Frame-Options', 'DENY');
        $back = $this->post('/oauth/authorize', ['auth_token' => session('authToken')])->assertRedirect()->headers->get('Location');
        expect($back)->toStartWith(CLAUDE_CALLBACK);
        parse_str(parse_url($back, PHP_URL_QUERY), $answer);

        $tokens = $this->post('/oauth/token', [
            'grant_type' => 'authorization_code', 'client_id' => $clientId, 'redirect_uri' => CLAUDE_CALLBACK,
            'code' => $answer['code'], 'code_verifier' => $verifier,
        ])->assertOk()->json();

        return $tokens + ['client_id' => $clientId];
    };

    $this->mcp = function (string $token, string $method = 'tools/list', array $params = []) {
        // Each request from Claude is a new one, without the browser session of the test.
        app('auth')->forgetGuards();
        app('session')->flush();

        return $this->withToken($token)->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params], [
            'Accept' => 'application/json, text/event-stream',
        ]);
    };

    $this->refresh = fn (array $tokens) => $this->post('/oauth/token', [
        'grant_type' => 'refresh_token', 'client_id' => $tokens['client_id'], 'refresh_token' => $tokens['refresh_token'],
    ]);

    /** Calls a tool and returns what Claude gets back. */
    $this->tool = function (string $name, array $input = [], ?string $error = null) {
        Passport::actingAs($this->admin->fresh(), ['mcp:use']);
        $result = $this->postJson('/mcp', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $name, 'arguments' => (object) $input],
        ])->assertOk()->json('result');
        $text = $result['content'][0]['text'];

        if ($error !== null) {
            expect($result['isError'])->toBeTrue()->and($text)->toContain($error);

            return null;
        }

        expect($result['isError'])->toBeFalse($text);

        return json_decode($text, true);
    };
});

// ─── Access ──────────────────────────────────────────────────────────────────

test('Claude finds the sign-in on its own', function () {
    $header = $this->postJson('/mcp', [], ['Accept' => 'application/json, text/event-stream'])->assertUnauthorized()->headers->get('WWW-Authenticate');
    expect($header)->toContain('resource_metadata="http://localhost/.well-known/oauth-protected-resource/mcp"');

    $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk()
        ->assertJson(['resource' => 'http://localhost/mcp', 'authorization_servers' => ['http://localhost']]);
    $this->getJson('/.well-known/oauth-authorization-server')->assertOk()->assertJson([
        'issuer'                           => 'http://localhost',
        'registration_endpoint'            => 'http://localhost/oauth/register',
        'code_challenge_methods_supported' => ['S256'],
    ]);
});

test('a super admin connects Claude, which can renew its access', function () {
    $tokens = ($this->connect)($this->admin);

    ($this->mcp)($tokens['access_token'], 'initialize', [
        'protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'Claude', 'version' => '1'],
    ])->assertOk()->assertJsonPath('result.serverInfo.name', 'URL Shortener Super Admin');
    $tools = ($this->mcp)($tokens['access_token'])->assertOk()->json('result.tools');
    expect($tools)->toHaveCount(37);

    $new = ($this->refresh)($tokens)->assertOk()->json();
    ($this->mcp)($new['access_token'])->assertOk();
    ($this->mcp)($tokens['access_token'])->assertUnauthorized();
});

test('every tool says whether it only reads', function () {
    Passport::actingAs($this->admin, ['mcp:use']);

    foreach ($this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->json('result.tools') as $tool) {
        expect(isset($tool['annotations']['readOnlyHint']) || isset($tool['annotations']['destructiveHint']))->toBeTrue($tool['name'])
            ->and((bool) preg_match('/^(get|list)_/', $tool['name']))->toBe($tool['annotations']['readOnlyHint'] ?? false, $tool['name']);
    }
});

test('a customer cannot connect Claude or use the connector', function () {
    $clientId = $this->postJson('/oauth/register', ['redirect_uris' => [CLAUDE_CALLBACK]])->json('client_id');
    $this->actingAs($this->customer, 'web')->get('/oauth/authorize?' . http_build_query([
        'response_type' => 'code', 'client_id' => $clientId, 'redirect_uri' => CLAUDE_CALLBACK,
        'code_challenge' => str_repeat('a', 43), 'code_challenge_method' => 'S256',
    ]))->assertForbidden();

    Passport::actingAs($this->customer, ['mcp:use']);
    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertForbidden();
});

test('someone who is not signed in has to sign in first', function () {
    $clientId = $this->postJson('/oauth/register', ['redirect_uris' => [CLAUDE_CALLBACK]])->json('client_id');
    $this->get('/oauth/authorize?' . http_build_query([
        'response_type' => 'code', 'client_id' => $clientId, 'redirect_uri' => CLAUDE_CALLBACK,
        'code_challenge' => str_repeat('a', 43), 'code_challenge_method' => 'S256',
    ]))->assertRedirect('/login');

    $this->post('/login', ['email' => $this->admin->email, 'password' => 'password'])->assertRedirectContains('/oauth/authorize?');
});

test('only Claude can register', function (string $address, int $status) {
    $this->postJson('/oauth/register', ['redirect_uris' => [$address]])->assertStatus($status);
})->with([
    [CLAUDE_CALLBACK, 201],
    ['http://localhost:3118/callback', 201],
    ['https://evil.example/api/mcp/auth_callback', 400],
    ['https://claude.ai.evil.example/api/mcp/auth_callback', 400],
    ['http://localhost.evil.example/callback', 400],
]);

test('access ends with the role, a suspension or a new password', function (string $change, int $status) {
    $tokens = ($this->connect)($this->admin);
    ($this->mcp)($tokens['access_token'])->assertOk();

    $admin = $this->admin->fresh();
    match ($change) {
        'role'       => $admin->syncRoles(['individual']),
        'suspension' => $admin->update(['is_active' => false]),
        'password'   => $admin->update(['password' => Hash::make('something new')]),
    };

    ($this->mcp)($tokens['access_token'])->assertStatus($status);
})->with([['role', 403], ['suspension', 403], ['password', 401]]);

test('a super admin sees the connection and what Claude changed, and disconnects it', function () {
    $tokens = ($this->connect)($this->admin);
    ($this->mcp)($tokens['access_token'], 'tools/call', ['name' => 'delete_user', 'arguments' => ['id' => $this->customer->ulid]])->assertOk();
    app('auth')->forgetGuards();

    $this->flushHeaders()->actingAs($this->customer, 'web')->get('/super-admin/claude')->assertForbidden();
    $this->actingAs($this->admin, 'web')->get('/super-admin/claude')->assertOk()
        ->assertSee('http://localhost/mcp')->assertSee('claude.ai')->assertSee('Delete User')->assertSee($this->customer->ulid);

    $connection = app(ClaudeConnectionService::class)->active()->sole();
    $this->delete("/super-admin/claude/{$connection->id}")->assertSessionHas('success');

    $this->get('/super-admin/claude')->assertSee('Claude is not connected.');
    ($this->mcp)($tokens['access_token'])->assertUnauthorized();
    ($this->refresh)($tokens)->assertStatus(400)->assertJson(['error' => 'invalid_grant']);
});

test('the clean-up keeps connections that Claude can still renew', function () {
    $tokens = ($this->connect)($this->admin);
    $this->postJson('/oauth/register', ['redirect_uris' => [CLAUDE_CALLBACK]]);

    $this->travel(20)->days();
    $this->artisan('passport:purge');
    expect(app(ClaudeConnectionService::class)->active())->toHaveCount(1);
    ($this->refresh)($tokens)->assertOk();

    $this->travel(20)->days();
    app(ClaudeConnectionService::class)->deleteUnusedClients();
    expect(Passport::client()->newQuery()->pluck('id')->all())->toBe([$tokens['client_id']]);
});

// ─── Tools ───────────────────────────────────────────────────────────────────

test('Claude manages accounts', function () {
    expect(($this->tool)('list_users', ['search' => $this->customer->email])['items'][0]['id'])->toBe($this->customer->ulid);

    $new = ($this->tool)('create_user', ['name' => 'New Person', 'email' => 'new@example.com']);
    expect($new)->toMatchArray(['role' => 'individual', 'is_active' => true, 'plan' => Plan::free()->name]);
    expect(($this->tool)('list_users', ['plan_id' => Plan::free()->ulid])['items'][0]['email'])->toBe('new@example.com');
    ($this->tool)('create_user', ['name' => 'Again', 'email' => 'new@example.com'], error: 'already been taken');

    $changed = ($this->tool)('update_user', ['id' => $new['id'], 'name' => 'Renamed', 'is_active' => false]);
    expect($changed)->toMatchArray(['name' => 'Renamed', 'email' => 'new@example.com', 'is_active' => false]);
    ($this->tool)('update_user', ['id' => $this->admin->ulid, 'is_active' => false], error: 'cannot deactivate');

    ($this->tool)('set_user_password', ['id' => $new['id'], 'password' => 'a-new-password']);
    expect(Hash::check('a-new-password', User::firstWhere('email', 'new@example.com')->password))->toBeTrue()
        ->and(ActivityLog::latest('id')->first()->properties)->toBe(['id' => $new['id']]);

    ($this->tool)('delete_user', ['id' => $new['id']]);
    expect(($this->tool)('get_user', ['id' => $new['id']])['deleted_at'])->not->toBeNull();
    ($this->tool)('restore_user', ['id' => $new['id']]);
    expect(($this->tool)('get_user', ['id' => $new['id']]))->toMatchArray(['deleted_at' => null, 'panel_url' => "http://localhost/super-admin/users/{$new['id']}"]);

    expect(($this->tool)('set_user_role', ['id' => $new['id'], 'role' => 'super_admin'])['role'])->toBe('super_admin');
    ($this->tool)('delete_user', ['id' => $new['id']], error: 'Cannot delete a super admin.');
    ($this->tool)('set_user_role', ['id' => $this->admin->ulid, 'role' => 'individual'], error: 'cannot take the super admin role');
    ($this->tool)('get_user', ['id' => 'nope'], error: 'no such record');
});

test('Claude manages teams', function () {
    $team = Team::create(['name' => 'Shop', 'slug' => 'shop', 'owner_id' => $this->customer->id, 'is_active' => true]);
    $team->members()->create(['user_id' => $this->customer->id, 'role' => 'owner']);

    expect(($this->tool)('list_teams', ['search' => 'sho', 'status' => 'active'])['items'][0])->toMatchArray(['id' => $team->ulid, 'members' => 1]);
    expect(($this->tool)('update_team', ['id' => $team->ulid, 'description' => 'Sells things']))->toMatchArray(['name' => 'Shop', 'description' => 'Sells things', 'is_active' => true]);
    expect(($this->tool)('get_team', ['id' => $team->ulid])['members'])->toBe([['email' => $this->customer->email, 'role' => 'owner']]);
    ($this->tool)('delete_team', ['id' => $team->ulid]);
    expect($team->fresh()->trashed())->toBeTrue();
    ($this->tool)('restore_team', ['id' => $team->ulid]);
    expect($team->fresh()->trashed())->toBeFalse();
});

test('Claude blocks links and websites', function () {
    $link = Link::create(['user_id' => $this->customer->id, 'short_code' => 'spring', 'destination_url' => 'https://shop.bad.example/sale']);

    expect(($this->tool)('list_links', ['search' => 'http://localhost/spring'])['items'][0])->toMatchArray(['id' => $link->ulid, 'opens' => true]);
    expect(($this->tool)('set_link_blocked', ['id' => $link->ulid, 'blocked' => true]))->toMatchArray(['marked_as_blocked' => true, 'opens' => false]);
    expect(($this->tool)('list_links', ['status' => 'blocked'])['total'])->toBe(1);
    ($this->tool)('set_link_blocked', ['id' => $link->ulid, 'blocked' => false]);

    app(SpamDetectionService::class)->saveWebsites('blocklist', 'old.example');
    expect(($this->tool)('update_blocked_websites', ['list' => 'blocklist', 'add' => ['https://www.bad.example/x'], 'remove' => ['old.example']]))
        ->toBe(['blocklist' => ['bad.example']]);
    expect(($this->tool)('get_blocked_websites')['blocklist'])->toBe(['bad.example']);
    expect(($this->tool)('list_links')['items'][0])->toMatchArray(['marked_as_blocked' => false, 'opens' => false]);
});

test('Claude answers tickets', function () {
    app(SpamDetectionService::class)->saveWebsites('blocklist', 'bad.example');
    $ticket = SupportTicket::create(['user_id' => $this->customer->id, 'topic' => 'blocked', 'subject' => 'My shop', 'url' => 'https://bad.example/', 'status' => 'open']);
    $ticket->addMessage($this->customer, 'Please allow it.', isStaff: false, status: 'open');

    expect(($this->tool)('list_tickets', ['status' => 'open'])['items'][0])->toMatchArray(['id' => $ticket->ulid, 'is_blocked' => true]);
    ($this->tool)('reply_to_ticket', ['id' => $ticket->ulid], error: 'message');
    expect(($this->tool)('reply_to_ticket', ['id' => $ticket->ulid, 'message' => 'We are looking.'])['status'])->toBe('answered');
    expect(array_column(($this->tool)('get_ticket', ['id' => $ticket->ulid])['messages'], 'text', 'from'))
        ->toBe(['customer' => 'Please allow it.', 'super admin' => 'We are looking.']);

    ($this->tool)('allow_ticket_address', ['id' => $ticket->ulid, 'address' => 'https://other.example/'], error: 'different one now');
    expect(($this->tool)('allow_ticket_address', ['id' => $ticket->ulid, 'address' => 'https://bad.example/']))->toMatchArray(['status' => 'closed', 'is_blocked' => false]);
    Notification::assertSentToTimes($this->customer, TicketAnsweredNotification::class, 2);
});

test('Claude manages plans', function () {
    $plan = ($this->tool)('create_plan', ['name' => 'Tiny', 'price_monthly' => 99, 'price_yearly' => 990, 'features' => ['links_per_month' => 50, 'qrcode' => '1']]);
    expect($plan)->toMatchArray(['price_monthly' => '99.00', 'currency' => 'INR', 'is_public' => true, 'features' => ['links_per_month' => '50', 'qrcode' => '1']]);

    $plan = ($this->tool)('update_plan', ['id' => $plan['id'], 'is_public' => false, 'features' => ['qrcode' => '', 'bulk_links' => '1']]);
    expect($plan)->toMatchArray(['name' => 'Tiny', 'price_monthly' => '99.00', 'is_public' => false, 'features' => ['links_per_month' => '50', 'bulk_links' => '1']]);

    $ids = array_column(($this->tool)('list_plans')['plans'], 'id');
    expect(end($ids))->toBe($plan['id']);
    expect(($this->tool)('reorder_plans', ['ids' => array_reverse($ids)])['order'][0])->toBe('Tiny');
    ($this->tool)('delete_plan', ['id' => $plan['id']]);
    expect(Plan::firstWhere('name', 'Tiny'))->toBeNull();
});

test('Claude manages subscriptions and invoices', function () {
    $free = Plan::free();
    $paid = Plan::where('price_monthly', '>', 0)->first();
    $sub  = $this->customer->subscriptions()->create([
        'plan_id' => $free->id, 'gateway' => 'none', 'status' => 'active', 'current_period_start' => '2026-12-01', 'current_period_end' => '2027-01-01',
    ]);
    $invoice = $this->customer->invoices()->create([
        'subscription_id' => $sub->id, 'plan_id' => $free->id, 'gateway' => 'razorpay', 'amount' => 10, 'tax' => 0, 'total' => 10, 'currency' => 'INR', 'status' => 'open',
    ]);

    ($this->tool)('delete_plan', ['id' => $free->ulid], error: 'active subscriptions');
    expect(($this->tool)('list_subscriptions', ['plan_id' => $free->ulid, 'status' => 'active'])['items'][0]['customer'])->toBe($this->customer->email);
    expect(($this->tool)('update_subscription', ['id' => $sub->ulid, 'plan_id' => $paid->ulid]))
        ->toMatchArray(['plan' => $paid->name, 'status' => 'active', 'current_period_end' => '2027-01-01T00:00:00+00:00']);
    expect(($this->tool)('cancel_subscription', ['id' => $sub->ulid]))->toMatchArray(['status' => 'cancelled', 'ends_at' => '2027-01-01T00:00:00+00:00']);
    expect(($this->tool)('get_subscription', ['id' => $sub->ulid])['newest_invoices'][0]['id'])->toBe($invoice->ulid);

    expect(($this->tool)('list_invoices', ['search' => $invoice->ulid])['total'])->toBe(1);
    expect(($this->tool)('void_invoice', ['id' => $invoice->ulid])['status'])->toBe('void');
    ($this->tool)('void_invoice', ['id' => $invoice->ulid], error: 'already voided');
    expect(($this->tool)('get_invoice', ['id' => $invoice->ulid])['subscription_id'])->toBe($sub->ulid);
});

test('Claude reads the numbers and changes settings without seeing secrets', function () {
    expect(($this->tool)('get_dashboard'))->toMatchArray(['users' => User::count(), 'open_tickets' => 0]);
    expect(($this->tool)('get_analytics', ['from' => '2026-12-01', 'to' => '2026-12-28']))->toMatchArray(['from' => '2026-12-01', 'to' => '2026-12-28']);

    setting('general.site_name'); // cached
    ($this->tool)('update_setting', ['group' => 'general', 'key' => 'site_name', 'value' => 'Shorty']);
    ($this->tool)('update_setting', ['group' => 'payment', 'key' => 'razorpay_key_secret', 'value' => 'hush']);
    ($this->tool)('update_setting', ['group' => 'spam', 'key' => 'blocklist', 'value' => ''], error: 'update_blocked_websites');

    expect(setting('general.site_name'))->toBe('Shorty')
        ->and(json_encode(($this->tool)('list_settings')))->toContain('Shorty')->not->toContain('hush')
        ->and(ActivityLog::all()->toJson())->not->toContain('hush');
});

// ─── The pages that share their code with the tools ──────────────────────────

test('the super admin pages still work', function () {
    $this->actingAs($this->admin, 'web');
    $sub = $this->customer->subscriptions()->create(['plan_id' => Plan::free()->id, 'gateway' => 'none', 'status' => 'active']);

    foreach (['', '/users?search=a&status=active&role=individual', '/teams?status=deleted', '/links?status=blocked&search=x', '/tickets?status=open', '/plans',
        '/subscriptions?status=active&search=', '/invoices?status=paid', '/settings', '/analytics', "/subscriptions/{$sub->ulid}"] as $page) {
        $this->get("/super-admin{$page}")->assertOk();
    }

    $this->post('/super-admin/users', ['name' => 'Ann', 'email' => 'ann@example.com', 'password' => 'password1', 'password_confirmation' => 'password1', 'role' => 'individual', 'is_active' => '1'])->assertSessionHasNoErrors();
    $ann = User::firstWhere('email', 'ann@example.com');
    $this->put("/super-admin/users/{$ann->ulid}", ['name' => 'Anna', 'email' => 'ann@example.com', 'password' => '', 'is_active' => '0'])->assertSessionHasNoErrors();
    expect($ann->refresh())->name->toBe('Anna')->is_active->toBeFalse();

    $this->post('/super-admin/plans', ['name' => 'Big', 'price_monthly' => '5', 'price_yearly' => '50', 'currency' => 'USD', 'features' => ['qrcode' => '1']])->assertSessionHasNoErrors();
    $plan = Plan::firstWhere('name', 'Big');
    $this->put("/super-admin/plans/{$plan->ulid}", ['name' => 'Bigger', 'price_monthly' => '6', 'price_yearly' => '60', 'features' => ['bulk_links' => '1']])->assertSessionHasNoErrors();
    expect($plan->refresh()->name)->toBe('Bigger')->and($plan->features()->pluck('feature_value', 'feature_key')->all())->toBe(['bulk_links' => '1']);

    $this->put('/super-admin/settings', ['settings' => ['general' => ['site_name' => 'X']]])->assertSessionHasNoErrors();
    expect(setting('general.site_name'))->toBe('X');
    $this->patch("/super-admin/subscriptions/{$sub->ulid}/cancel")->assertSessionHas('success');
    expect($sub->refresh()->status)->toBe('cancelled');
});
