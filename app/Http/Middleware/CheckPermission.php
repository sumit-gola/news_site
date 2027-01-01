<?php

namespace App\Http\Middleware;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * Usage in routes:
     *   ->middleware('permission:users.create')
     *   ->middleware('permission:articles.approve,articles.edit')
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (! $request->user()) {
            abort(401);
        }

        // Keep permission checks and membership changes atomic during concurrent edits.
        if (! $request->isMethodSafe() && $request->routeIs('admin.users.*', 'admin.roles.*')) {
            return DB::transaction(function () use ($request, $next, $permissions) {
                Role::orderBy('id')->lockForUpdate()->pluck('id');
                abort_unless($request->user()->refresh()->isActive(), 403);
                $target = $request->route('user') ?? $request->route('role');
                if ($target instanceof User || $target instanceof Role) {
                    $target->refresh();
                }

                return $this->authorizeRequest($request, $next, $permissions);
            });
        }

        return $this->authorizeRequest($request, $next, $permissions);
    }

    private function authorizeRequest(Request $request, Closure $next, array $permissions): Response
    {
        foreach ($permissions as $permission) {
            if ($request->user()->hasPermission($permission)) {
                return $next($request);
            }
        }

        abort(403, 'You do not have permission to perform this action.');
    }
}
