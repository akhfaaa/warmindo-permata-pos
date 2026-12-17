<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun Anda tidak aktif atau sesi tidak valid.'], 403);
            }
            return redirect()->route('login');
        }

        $normalizedRoles = array_map(fn (string $role) => strtoupper(trim($role)), $roles);

        if (! empty($normalizedRoles) && ! in_array($user->normalizedRole(), $normalizedRoles, true)) {
            $message = "Akses ditolak. Peran {$user->roleLabel()} tidak memiliki izin untuk melakukan aksi ini.";
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }
            abort(403, $message);
        }

        return $next($request);
    }
}
