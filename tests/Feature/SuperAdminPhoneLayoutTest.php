<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\File;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

test('the super admin menu can be opened on a phone', function () {
    $this->seed(DatabaseSeeder::class);
    $admin = User::factory()->create(['is_active' => true])->assignRole('super_admin');

    $this->actingAs($admin)->get('/super-admin/users')->assertOk()
        ->assertSee('id="sidebar-open"', false)
        ->assertSee('data-label="Status"', false);
});

test('every cell after the first in a stacking table has a label for phones', function () {
    $missing = [];

    foreach (File::allFiles(resource_path('views/super-admin')) as $file) {
        preg_match_all('/<table class="sa-table.*?<\/table>/s', $file->getContents(), $tables);

        foreach ($tables[0] as $table) {
            foreach (array_slice(explode('<tr', $table), 1) as $row) {
                preg_match_all('/<td\b[^>]*>/', $row, $cells);

                foreach (array_slice($cells[0], 1) as $cell) {
                    if (! str_contains($cell, 'data-label=')) {
                        $missing[] = $file->getRelativePathname().': '.$cell;
                    }
                }
            }
        }
    }

    expect($missing)->toBe([]);
});
