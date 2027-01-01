<?php

use App\Models\Article;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    $this->reader = User::factory()->create();
    $this->role = Role::create(['name' => 'staff', 'display_name' => 'Staff']);
    $this->reader->assignRole('staff');
});

test('inactive users cannot log in or continue a session', function () {
    $this->admin->update(['status' => 'inactive']);
    $this->post('/login', ['email' => $this->admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->actingAs($this->admin)->get('/admin/users')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('accounts need the specific permission for each operation', function () {
    $this->role->syncPermissionsByName(['users.view']);
    $this->actingAs($this->reader)->get('/admin/users')->assertOk();
    $this->get('/admin/roles')->assertForbidden();
    $this->post('/admin/users', [])->assertForbidden();
    $this->reader->permissions()->attach(Permission::where('name', 'roles.view')->firstOrFail());
    $this->actingAs($this->reader->fresh())->get('/admin/roles')->assertOk();
});

test('admins can access user management without email verification', function () {
    $this->admin->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($this->admin)->get('/admin/users')->assertOk();
    $this->get('/email/verify')->assertNotFound();

    $url = route('admin.users.update', $this->reader);
    $this->put($url, [
        'name' => 'Updated', 'email' => $this->reader->email, 'status' => 'active',
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($this->reader->fresh()->name)->toBe('Updated');
    $this->patch(route('admin.users.toggle-status', $this->admin))->assertForbidden();
    $this->put(route('admin.roles.update', $this->role), [
        'display_name' => 'Staff', 'color' => 'blue', 'permissions' => ['users.view'],
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($this->role->fresh()->permissions->pluck('name')->all())->toBe(['users.view']);
});

test('an unverified admin can delete an unassigned role but a viewer cannot', function () {
    $this->admin->forceFill(['email_verified_at' => null])->save();
    $role = Role::create(['name' => 'unused', 'display_name' => 'Unused']);
    $url = route('admin.roles.destroy', $role);

    $this->actingAs($this->reader)->delete($url)->assertForbidden();
    $this->actingAs($this->admin)->delete($url)->assertRedirect()->assertSessionHas('success');
    $this->assertModelMissing($role);
});

test('self deletion and deactivation are blocked including mixed bulk selections', function () {
    $this->actingAs($this->admin)->patch(route('admin.users.toggle-status', $this->admin))->assertForbidden();
    $this->delete('/admin/users', ['ids' => [$this->reader->id, (string) $this->admin->id]])->assertForbidden();
    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertForbidden();
    expect(User::count())->toBe(2);
});

test('delegated managers cannot grant permissions they lack or change an administrator', function () {
    $this->role->syncPermissionsByName(['users.edit', 'roles.assign', 'roles.edit']);
    $this->actingAs($this->reader)->patch(route('admin.users.toggle-status', $this->admin))->assertForbidden();
    $this->put(route('admin.roles.update', $this->role), [
        'display_name' => 'Staff', 'color' => 'blue', 'permissions' => ['users.delete'],
    ])->assertForbidden();
    $target = User::factory()->create();
    $this->put(route('admin.users.update', $target), [
        'name' => 'Test', 'email' => $target->email, 'status' => 'active', 'role' => 'admin',
    ])->assertForbidden();
});

test('updates support omitted passwords and clear verification timestamps after email changes', function () {
    $this->actingAs($this->admin)->put(route('admin.users.update', $this->reader), [
        'name' => 'Updated', 'email' => 'changed@example.org', 'status' => 'active', 'role' => 'staff',
    ])->assertRedirect()->assertSessionHasNoErrors();
    expect($this->reader->fresh()->email_verified_at)->toBeNull();
    expect($this->reader->fresh()->password)->toBe($this->reader->password);
    $this->delete(route('admin.roles.destroy', $this->role))->assertSessionHas('error');
    $this->assertDatabaseHas('activity_logs', ['action' => 'updated']);
});

test('own draft permissions exclude other authors and published articles', function () {
    $this->role->syncPermissionsByName(['articles.edit_own']);
    $article = new Article(['user_id' => $this->reader->id, 'status' => 'draft']);
    expect($this->reader->can('update', $article))->toBeTrue();
    $article->status = 'published';
    expect($this->reader->can('update', $article))->toBeFalse();
    $article->status = 'draft';
    $article->user_id = $this->admin->id;
    expect($this->reader->can('update', $article))->toBeFalse();
});

test('role changes are logged and revocations survive reseeding', function () {
    $adminRole = Role::where('name', 'admin')->firstOrFail();
    $keep = $adminRole->permissions->pluck('name')->reject(fn ($name) => $name === 'users.delete')->values()->all();
    $this->actingAs($this->admin)->put(route('admin.roles.update', $adminRole), [
        'display_name' => 'Admin', 'color' => 'red', 'permissions' => $keep,
    ])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseHas('activity_logs', ['subject_type' => Role::class, 'action' => 'updated']);
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->actingAs($this->admin->fresh())->delete(route('admin.users.destroy', $this->reader))->assertForbidden();
});

test('seeding never creates or promotes a default user', function () {
    $account = User::factory()->unverified()->create(['email' => 'admin@newsportal.com']);
    $this->seed(RolesAndPermissionsSeeder::class);
    expect($account->fresh()->isAdmin())->toBeFalse();
    expect($account->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('upgrading a legacy administrator preserves membership and adds management permissions', function () {
    $this->admin->assignRole('staff');
    $this->role->syncPermissionsByName(['analytics.view']);
    Role::where('name', 'admin')->firstOrFail()->permissions()->detach();
    $migration = require database_path('migrations/2026_12_27_000001_register_management_permissions.php');
    $migration->up();
    expect($this->admin->fresh()->permissionNames())->toContain('analytics.view', ...Role::ADMIN_REQUIRED);
    expect($this->admin->roles()->count())->toBe(2);
});

test('deactivation clears persistent sessions and remember tokens', function () {
    config(['session.driver' => 'database']);
    DB::table('sessions')->insert([
        'id' => 'test-session', 'user_id' => $this->reader->id, 'payload' => '', 'last_activity' => time(),
    ]);
    $this->actingAs($this->admin)->patch(route('admin.users.toggle-status', $this->reader))->assertRedirect();
    $this->assertDatabaseMissing('sessions', ['id' => 'test-session']);
    expect($this->reader->fresh()->getRawOriginal('remember_token'))->toBeNull();
});

test('management page ID lists remain JSON arrays when earlier rows are excluded', function () {
    $this->admin->forceFill(['created_at' => now()->addMinute()])->save();
    $this->actingAs($this->admin)->get('/admin/users')->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/users/index')
            ->where('manageable', [$this->reader->id]));
    $this->role->syncPermissionsByName(['roles.view', 'users.view']);
    $this->actingAs($this->reader->fresh())->get('/admin/roles')->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/roles/index')
            ->where('manageable', [$this->role->id]));
    $this->get('/admin/users')->assertOk()
        ->assertInertia(fn ($page) => $page->where('assignable', [$this->role->id]));
});
