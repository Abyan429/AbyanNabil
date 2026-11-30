<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->is_active) {
            abort(403, 'Akun Anda tidak memiliki akses.');
        }

        foreach ($permissions as $permission) {
            if (! $user->hasPermissionTo($permission)) {
                abort(403, 'Izin '.$permission.' tidak tersedia untuk akun Anda.');
            }
        }

        return $next($request);
    }
}
