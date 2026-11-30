<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Pastikan request berasal dari pegawai internal aktif dengan peran SOTK yang diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::guard('web')->user();

        if ($user === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        if (! $user->is_active) {
            abort(403, 'Akun pegawai tidak aktif.');
        }

        if ($roles !== [] && ! $user->hasRole($roles)) {
            abort(403, 'Anda tidak memiliki hak akses SOTK untuk modul atau aksi ini.');
        }

        return $next($request);
    }
}
