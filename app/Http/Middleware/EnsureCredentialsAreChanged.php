<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCredentialsAreChanged
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->must_change_credentials) {
            return $next($request);
        }

        $allowedRoutes = [
            'logout',
            'account.credentials.update',
            'admin.dashboard',
            'guru.dashboard',
            'siswa.dashboard',
        ];

        if (\in_array($request->route()?->getName(), $allowedRoutes, true)) {
            return $next($request);
        }

        $dashboardRoute = match ($user->role?->name) {
            'admin' => 'admin.dashboard',
            'guru' => 'guru.dashboard',
            'siswa' => 'siswa.dashboard',
            default => abort(403),
        };

        return redirect()->route($dashboardRoute);

    }
}
