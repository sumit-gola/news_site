<?php

use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;

test('default roles and permissions can be seeded repeatedly', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $permissions = Permission::pluck('id')->all();
    $this->seed(RolesAndPermissionsSeeder::class);

    expect(Role::pluck('name')->all())->toEqualCanonicalizing(['admin', 'super_admin', 'author']);
    expect(Permission::pluck('id')->all())->toEqualCanonicalizing($permissions);
    foreach (['admin', 'super_admin'] as $name) {
        expect(Role::whereName($name)->firstOrFail()->permissions->modelKeys())
            ->toEqualCanonicalizing($permissions);
    }
    expect(Role::whereName('author')->firstOrFail()->permissions->pluck('name')->all())
        ->toBe(['articles.manage_own']);
});

test('legacy superadmin spelling and custom grants survive reseeding', function () {
    $role = Role::create(['name' => 'superadmin', 'display_name' => 'Legacy']);
    $this->seed(RolesAndPermissionsSeeder::class);
    $role->syncPermissionsByName(['users.view']);
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->assertDatabaseMissing('roles', ['name' => 'super_admin']);
    expect($role->fresh()->permissions->pluck('name')->all())->toBe(['users.view']);
});
