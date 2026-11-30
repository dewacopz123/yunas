<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CustomerPortalMiddleware
{
    /**
     * Pastikan hanya pelanggan terautentikasi (TB_M_CUSTOMERS) yang mengakses portal pelanggan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('customer')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated customer.'], 401);
            }

            return redirect()->route('portal.login');
        }

        return $next($request);
    }
}
