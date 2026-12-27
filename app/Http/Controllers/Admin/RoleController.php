<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    /**
     * List roles with their permissions.
     */
    public function index(): Response
    {
        $roles = Role::whereNotIn('name', Role::RETIRED_NAMES)->with('permissions')->withCount('users')->get();

        return Inertia::render('admin/roles/index', [
            'roles' => $roles,
            'manageable' => $roles->filter(fn (Role $role) => auth()->user()->canDelegate($role))->values()->modelKeys(),
            'permissions' => Permission::grouped(),
            'adminNames' => Role::ADMIN_NAMES,
            'adminRequired' => Role::ADMIN_REQUIRED,
        ]);
    }

    /**
     * Create a new role.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:50', 'unique:roles', 'regex:/^[a-z_]+$/', Rule::notIn(Role::RETIRED_NAMES)],
            'display_name' => ['required', 'string', 'max:100'],
            'description'  => ['nullable', 'string', 'max:255'],
            'color'        => ['required', 'string', 'in:red,blue,green,yellow,purple,gray,orange'],
            'permissions'  => ['nullable', 'array'],
            'permissions.*'=> ['string', 'exists:permissions,name'],
        ]);

        abort_unless(! in_array($validated['name'], Role::ADMIN_NAMES, true)
            && ! array_diff($validated['permissions'] ?? [], $request->user()->permissionNames()), 403);
        $role = Role::create([
            'name'         => $validated['name'],
            'display_name' => $validated['display_name'],
            'description'  => $validated['description'] ?? null,
            'color'        => $validated['color'],
        ]);

        if (! empty($validated['permissions'])) {
            $role->syncPermissionsByName($validated['permissions']);
        }

        ActivityLog::record('created', "Created role {$role->name}", $role, ['permissions' => $validated['permissions'] ?? []]);

        return back()->with('success', 'Role created successfully.');
    }

    /**
     * Update role details and permissions.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'display_name' => ['required', 'string', 'max:100'],
            'description'  => ['nullable', 'string', 'max:255'],
            'color'        => ['required', 'string', 'in:red,blue,green,yellow,purple,gray,orange'],
            'permissions'  => ['nullable', 'array'],
            'permissions.*'=> ['string', 'exists:permissions,name'],
        ]);

        $before = $role->permissions->pluck('name')->all();
        $after = $validated['permissions'] ?? [];
        abort_unless($request->user()->canDelegate($role)
            && ! array_diff($after, $request->user()->permissionNames()), 403);
        if ($role->name === 'admin') {
            abort_if(! empty(array_diff(Role::ADMIN_REQUIRED, $after)), 403);
        }

        $role->update([
            'display_name' => $validated['display_name'],
            'description'  => $validated['description'] ?? null,
            'color'        => $validated['color'],
        ]);

        $role->syncPermissionsByName($after);
        ActivityLog::record('updated', "Updated role {$role->name}", $role, compact('before', 'after'));

        return back()->with('success', 'Role updated successfully.');
    }

    /**
     * Delete a role (cannot delete core roles).
     */
    public function destroy(Role $role): RedirectResponse
    {
        if (in_array($role->name, Role::ADMIN_NAMES, true)) {
            return back()->with('error', 'Cannot delete system roles.');
        }

        abort_unless(auth()->user()->canDelegate($role), 403);
        if ($role->users()->exists()) {
            return back()->with('error', 'Reassign users before deleting this role.');
        }

        ActivityLog::record('deleted', "Deleted role {$role->name}", $role, ['permissions' => $role->permissions->pluck('name')]);
        $role->delete();

        return back()->with('success', 'Role deleted successfully.');
    }
}
