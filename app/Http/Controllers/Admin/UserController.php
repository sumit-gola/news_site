<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * List users with role/status filters and pagination.
     */
    public function index(Request $request): Response
    {
        $query = User::with([
            'roles' => fn ($roles) => $roles->whereNotIn('roles.name', Role::RETIRED_NAMES),
        ])
            ->when($request->search, fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            }))
            ->when($request->role, fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', $request->role)))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest();

        $users = $query->paginate(10)->withQueryString();
        $users->getCollection()->load(['permissions', 'roles.permissions']);
        $manageable = $users->getCollection()->filter(fn (User $user) => $request->user()->canManageAccount($user))->values()->modelKeys();
        $roles = Role::whereNotIn('name', Role::RETIRED_NAMES)->with('permissions')->get();

        $assignable = $roles->filter(fn (Role $role) => $request->user()->canDelegate($role))->values()->modelKeys();
        $roles->each->unsetRelation('permissions');
        foreach ($users as $listedUser) {
            $listedUser->unsetRelation('permissions');
            $listedUser->roles->each->unsetRelation('permissions');
        }

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'manageable' => $manageable,
            'assignable' => $assignable,
            'roles' => $roles,
            'filters' => $request->only(['search', 'role', 'status']),
        ]);
    }

    /**
     * Create a new user.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role'     => ['required', 'string', 'exists:roles,name', Rule::notIn(Role::RETIRED_NAMES)],
            'status'   => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $this->authorizeAssignment($request, $validated['role']);
        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'status'   => $validated['status'],
        ]);

        $user->assignRole($validated['role']);

        ActivityLog::record('created', "Created user {$user->name}", $user, [
            'name'  => $user->name,
            'email' => $user->email,
            'role'  => $validated['role'],
        ]);

        return back()->with('success', 'User created successfully.');
    }

    /**
     * Update an existing user.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role'     => ['nullable', 'string', 'exists:roles,name', Rule::notIn(Role::RETIRED_NAMES)],
            'status'   => ['required', Rule::in(['active', 'inactive'])],
        ]);

        abort_unless($request->user()->canManageAccount($user), 403);
        $roles = $user->roles->pluck('name')->all();
        $changeRole = ! empty($validated['role']) && ! in_array($validated['role'], $roles, true);
        if ($changeRole) {
            $this->authorizeAssignment($request, $validated['role']);
        }

        $before = ['roles' => $roles, 'name' => $user->name, 'email' => $user->email, 'status' => $user->status];

        if ($user->email !== $validated['email']) {
            $user->email_verified_at = null;
        }
        $user->update([
            'name'   => $validated['name'],
            'email'  => $validated['email'],
            'status' => $validated['status'],
        ]);

        if (! empty($validated['password'])) {
            $user->update(['password' => Hash::make($validated['password'])]);
        }

        if ($changeRole) {
            $user->syncRoles([$validated['role']]);
        }

        ActivityLog::record('updated', "Updated user {$user->name}", $user, [
            'before' => $before,
            'after'  => ['roles' => $user->roles->pluck('name')->all(), 'name' => $user->name, 'email' => $user->email, 'status' => $user->status],
        ]);

        return back()->with('success', 'User updated successfully.');
    }

    /**
     * Delete a user.
     */
    public function destroy(User $user): RedirectResponse
    {
        abort_unless(auth()->user()->canManageAccount($user), 403);

        DB::transaction(function () use ($user) {
            ActivityLog::record('deleted', "Deleted user {$user->name}", $user);
            $user->delete();
        });

        return back()->with('success', 'User deleted successfully.');
    }

    /**
     * Bulk delete users.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $request->validate([
            'ids'   => ['required', 'array'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        $users = User::with(['roles.permissions', 'permissions'])->whereKey($request->input('ids'))->get();
        DB::transaction(function () use ($users) {
            foreach ($users as $user) {
                $this->destroy($user);
            }
        });

        return back()->with('success', $users->count().' users deleted.');
    }

    /**
     * Toggle user status (active ↔ inactive).
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        abort_unless(auth()->user()->canManageAccount($user), 403);
        $user->update(['status' => $user->status === 'active' ? 'inactive' : 'active']);
        ActivityLog::record('updated', "Toggled status for {$user->name} to {$user->status}", $user);

        return back()->with('success', 'User status updated.');
    }

    private function authorizeAssignment(Request $request, string $name): void
    {
        $role = Role::where('name', $name)->firstOrFail();
        abort_unless($role->name === $name, 403);
        abort_unless($request->user()->hasPermission('roles.assign') && $request->user()->canDelegate($role), 403);
    }
}
