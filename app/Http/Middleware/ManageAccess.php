<?php

namespace App\Http\Middleware;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ManageAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        return DB::transaction(function () use ($request, $next) {
            // Serialize changes to role definitions and membership before checking privileges.
            Role::orderBy('id')->lockForUpdate()->get();
            $actor = $request->user()->refresh();
            abort_unless($actor->isActive() && $actor->hasVerifiedEmail(), 403);
            foreach (['role', 'user'] as $key) {
                $target = $request->route($key);
                if ($target instanceof User || $target instanceof Role) {
                    $target->refresh();
                }
            }

            return $next($request);
        });
    }
}
