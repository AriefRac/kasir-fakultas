<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun portal belum aktif di MVP: semua rute operasional 403 (PLAN D17).
 */
class EnsureOperationalAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()?->isPortal(), 403, 'Portal belum tersedia.');

        return $next($request);
    }
}
