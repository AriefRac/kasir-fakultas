<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Setelah password direset Admin, pengguna wajib menggantinya dulu (FR-AUTH-04).
 */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Ganti password dulu.'], 403);
            }

            return redirect()->route('password.edit');
        }

        return $next($request);
    }
}
