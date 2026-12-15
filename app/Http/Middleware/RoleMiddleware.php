<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        $allowedRoles = explode(',', $role);

        if (! $user instanceof User || ! in_array($user->role?->name, $allowedRoles, true)) {
            abort(403);
        }

        return $next($request);
    }
}
