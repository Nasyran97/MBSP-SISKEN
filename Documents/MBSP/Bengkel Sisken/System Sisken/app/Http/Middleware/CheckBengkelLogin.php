<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the bengkel panel luar portal. Uses its own session keys, so a bengkel login can never
 * pass the staff `check.login` middleware (and the other way round).
 */
class CheckBengkelLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!session()->has('bengkel_account_id')) {
            return redirect()->route('bengkel-login')
                ->with('error', 'Sila log masuk untuk meneruskan.');
        }

        return $next($request);
    }
}
