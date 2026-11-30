<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->is_active) {
            abort(403, 'Akun Anda tidak memiliki akses.');
        }

        $allowed = array_map(
            fn (string $role): ?UserRole => UserRole::tryFrom($role),
            $roles,
        );

        if (! in_array($user->role, array_filter($allowed), true)) {
            abort(403, 'Peran Anda tidak diizinkan mengakses halaman ini.');
        }

        return $next($request);
    }
}
