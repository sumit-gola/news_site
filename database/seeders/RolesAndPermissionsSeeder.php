<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Permissions ────────────────────────────────────────────────────
        $permissions = [
            // Users
            ['name' => 'users.view',   'display_name' => 'View Users',   'group' => 'users'],
            ['name' => 'users.create', 'display_name' => 'Create Users', 'group' => 'users'],
            ['name' => 'users.edit',   'display_name' => 'Edit Users',   'group' => 'users'],
            ['name' => 'users.delete', 'display_name' => 'Delete Users', 'group' => 'users'],

            // Roles
            ['name' => 'roles.view',   'display_name' => 'View Roles',         'group' => 'roles'],
            ['name' => 'roles.create', 'display_name' => 'Create Roles',       'group' => 'roles'],
            ['name' => 'roles.edit',   'display_name' => 'Edit Roles',         'group' => 'roles'],
            ['name' => 'roles.delete', 'display_name' => 'Delete Roles',       'group' => 'roles'],
            ['name' => 'roles.assign', 'display_name' => 'Assign Roles',       'group' => 'roles'],

            // Articles
            ['name' => 'articles.view',    'display_name' => 'View Articles',    'group' => 'articles'],
            ['name' => 'articles.create',  'display_name' => 'Create Articles',  'group' => 'articles'],
            ['name' => 'articles.edit',    'display_name' => 'Edit Any Article', 'group' => 'articles'],
            ['name' => 'articles.delete',  'display_name' => 'Delete Articles',  'group' => 'articles'],
            ['name' => 'articles.approve', 'display_name' => 'Approve Articles', 'group' => 'articles'],
            ['name' => 'articles.publish', 'display_name' => 'Publish Articles', 'group' => 'articles'],

            ['name' => 'articles.edit_own', 'display_name' => 'Edit Own Drafts', 'group' => 'articles'],

            // Categories
            ['name' => 'categories.view',   'display_name' => 'View Categories',   'group' => 'categories'],
            ['name' => 'categories.create', 'display_name' => 'Create Categories', 'group' => 'categories'],
            ['name' => 'categories.edit',   'display_name' => 'Edit Categories',   'group' => 'categories'],
            ['name' => 'categories.delete', 'display_name' => 'Delete Categories', 'group' => 'categories'],

            ['name' => 'comments.manage', 'display_name' => 'Manage Comments', 'group' => 'comments'],
            ['name' => 'pages.manage', 'display_name' => 'Manage Pages', 'group' => 'pages'],
            ['name' => 'media.view', 'display_name' => 'View Media', 'group' => 'media'],
            ['name' => 'media.edit', 'display_name' => 'Edit Media', 'group' => 'media'],

            // Media
            ['name' => 'media.upload', 'display_name' => 'Upload Media', 'group' => 'media'],
            ['name' => 'media.delete', 'display_name' => 'Delete Media', 'group' => 'media'],

            // Analytics
            ['name' => 'analytics.view', 'display_name' => 'View Analytics', 'group' => 'analytics'],
        ];

        $admin = Role::firstOrCreate(['name' => 'admin'], [
            'display_name' => 'Admin',
            'description' => 'System administrator',
            'color' => 'red',
        ]);

        foreach ($permissions as $attributes) {
            $permission = Permission::firstOrCreate(['name' => $attributes['name']], $attributes);
            if ($admin->wasRecentlyCreated || $permission->wasRecentlyCreated || in_array($permission->name, Role::ADMIN_REQUIRED, true)) {
                $admin->permissions()->syncWithoutDetaching([$permission->id]);
            }
        }
    }
}
