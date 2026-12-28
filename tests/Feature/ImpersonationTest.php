<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);

    $this->admin = User::factory()->create(['ulid' => (string) Str::ulid(), 'is_active' => true]);
    $this->admin->assignRole('super_admin');
    $this->customer = User::factory()->create(['ulid' => (string) Str::ulid(), 'is_active' => true]);
    $this->customer->assignRole('individual');
});

test('a super admin can stop impersonating and gets their own account back', function () {
    $this->actingAs($this->admin)
        ->post(route('super-admin.impersonate', $this->customer))
        ->assertRedirect(route('app.dashboard'));
    $this->assertAuthenticatedAs($this->customer);
    $this->get('/app')->assertOk()->assertSee('Stop impersonating');

    $this->delete(route('super-admin.impersonate.stop'))->assertRedirect(route('super-admin.users.index'));

    $this->assertAuthenticatedAs($this->admin);
    expect(session()->has('impersonator_id'))->toBeFalse()
        ->and($this->customer->refresh()->impersonated_by)->toBeNull();
    $this->get(route('super-admin.users.index'))->assertOk();
});

test('a customer who is not being impersonated cannot use the stop address', function () {
    $this->actingAs($this->customer)->delete(route('super-admin.impersonate.stop'))->assertForbidden();

    $this->assertAuthenticatedAs($this->customer);
});

test('a customer cannot impersonate anyone', function () {
    $other = User::factory()->create(['ulid' => (string) Str::ulid(), 'is_active' => true]);

    $this->actingAs($this->customer)->post(route('super-admin.impersonate', $other))->assertForbidden();

    $this->assertAuthenticatedAs($this->customer);
});
