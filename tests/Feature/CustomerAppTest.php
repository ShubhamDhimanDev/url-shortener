<?php

use App\Models\Link;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);

    $this->user = User::factory()->create(['ulid' => (string) Str::ulid(), 'is_active' => true]);
    $this->user->assignRole('individual');
    $this->link = Link::create([
        'user_id' => $this->user->id, 'short_code' => 'spring', 'destination_url' => 'https://example.com/old', 'title' => 'Spring',
    ]);
    $this->actingAs($this->user);
});

function subscribeToPro(User $user): void
{
    Subscription::create([
        'subscribable_type' => User::class, 'subscribable_id' => $user->id, 'status' => 'active',
        'plan_id' => Plan::where('slug', 'pro')->value('id'), 'gateway' => 'razorpay',
    ]);
}

test('every customer page opens', function (bool $pro) {
    if ($pro) {
        subscribeToPro($this->user);
    }

    $ulid = $this->link->ulid;

    foreach ([
        '', '/links', '/links/create', "/links/{$ulid}", "/links/{$ulid}/edit", "/analytics/{$ulid}", "/qrcodes/{$ulid}",
        '/domains', '/domains/create', '/teams', '/teams/create', '/billing', '/billing/plans', '/profile',
    ] as $path) {
        $this->get("/app{$path}")->assertOk();
    }
})->with(['free' => false, 'pro' => true]);

test('an edited link is saved', function () {
    $this->put("/app/links/{$this->link->ulid}", [
        'destination_url' => 'https://example.com/new', 'title' => 'New', 'is_active' => '0', 'tag_ids' => '',
    ])->assertRedirect("/app/links/{$this->link->ulid}");

    expect($this->link->refresh())
        ->destination_url->toBe('https://example.com/new')
        ->is_active->toBeFalse();
});

test('another customer cannot edit the link', function () {
    $other = User::factory()->create(['ulid' => (string) Str::ulid(), 'is_active' => true]);
    $other->assignRole('individual');

    $this->actingAs($other)
        ->put("/app/links/{$this->link->ulid}", ['destination_url' => 'https://example.com/taken'])
        ->assertForbidden();

    expect($this->link->refresh()->destination_url)->toBe('https://example.com/old');
});

test('a blank password keeps the current one and ticking remove clears it', function () {
    $this->link->update(['password' => Hash::make('secret'), 'is_password_protected' => true]);
    $save = fn (array $extra) => $this->put("/app/links/{$this->link->ulid}", ['destination_url' => 'https://example.com', 'password' => ''] + $extra);

    $save([]);
    expect($this->link->refresh()->is_password_protected)->toBeTrue()
        ->and(Hash::check('secret', $this->link->password))->toBeTrue();

    $save(['remove_password' => '1']);
    expect($this->link->refresh()->is_password_protected)->toBeFalse();
});

test('visitors see an edited or paused link at once', function () {
    $this->get('/spring')->assertRedirect('https://example.com/old');

    $this->link->update(['destination_url' => 'https://example.com/new']);
    $this->get('/spring')->assertRedirect('https://example.com/new');

    $this->patch("/app/links/{$this->link->ulid}/toggle");
    expect($this->get('/spring')->isRedirect('https://example.com/new'))->toBeFalse();
});

test('a QR code can be made without choosing a file type', function () {
    Storage::fake('local');
    subscribeToPro($this->user);

    $this->post("/app/qrcodes/{$this->link->ulid}/generate")->assertRedirect()->assertSessionHas('success');
    $this->get("/app/qrcodes/{$this->link->ulid}")->assertOk()->assertSee('data:image/', false);
});
