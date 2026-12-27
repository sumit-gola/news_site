<?php

use App\Models\Role;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('the dashboard directs non-admin accounts to their landing page', function (?string $role, string $destination) {
    $user = User::factory()->create();

    if ($role !== null) {
        $user->roles()->attach(Role::create(['name' => $role, 'display_name' => ucfirst($role)]));
    }

    $this->actingAs($user);

    $this->get(route('dashboard'))->assertRedirect(route($destination));
})->with([
    'reader' => [null, 'home'],
    'retired manager' => [Role::RETIRED_NAMES[0], 'home'],
    'retired reporter' => [Role::RETIRED_NAMES[1], 'home'],
]);

test('admins can visit the editorial dashboard', function () {
    $user = User::factory()->create();
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    $user->assignRole('admin');

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});
