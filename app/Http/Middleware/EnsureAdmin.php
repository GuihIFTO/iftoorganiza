<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Vem depois de AuthenticateGoogle: deixa passar somente administradores. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            return response()->json(['message' => 'Área restrita a administradores.'], 403, ['Cache-Control' => 'no-store']);
        }

        return $next($request);
    }
}
