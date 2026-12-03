<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGoogleConfigured
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! preg_match('/^[\w-]+\.apps\.googleusercontent\.com$/D', (string) config('services.google.client_id'))) {
            return response('Login do Google ainda não configurado.', 503, ['Cache-Control' => 'no-store']);
        }

        return $next($request);
    }
}
