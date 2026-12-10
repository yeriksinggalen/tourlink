<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isActive()) {
            abort(403, 'Akun tidak aktif atau belum terautentikasi.');
        }

        if (! empty($roles) && ! $user->hasRole($roles)) {
            AuditLog::record('auth.forbidden', null, null, [
                'path' => $request->path(),
                'required_roles' => $roles,
                'user_role' => $user->role?->code,
            ], $user->id);

            abort(403, 'Anda tidak memiliki hak akses untuk fitur ini.');
        }

        return $next($request);
    }
}
