<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Diz ao navegador o que as páginas podem carregar e impede que sejam abertas dentro de outro site. */
class SecurityHeaders
{
    public const HEADERS = [
        // Só o próprio site, o login do Google, as fontes do Google, a foto da conta e a verificação da Cloudflare.
        'Content-Security-Policy' => "default-src 'self'; "
            ."script-src 'self' https://accounts.google.com/gsi/client https://challenges.cloudflare.com; "
            ."style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://accounts.google.com/gsi/style; "
            ."font-src 'self' https://fonts.gstatic.com; "
            ."img-src 'self' data: https://*.googleusercontent.com; "
            ."connect-src 'self' https://accounts.google.com/gsi/; "
            .'frame-src https://accounts.google.com/gsi/ https://challenges.cloudflare.com; '
            ."object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
        'Strict-Transport-Security' => 'max-age=15552000',
        'X-Frame-Options' => 'DENY',
        'X-Content-Type-Options' => 'nosniff',
        // Não usar no-referrer: o navegador deixaria de enviar a origem no botão Sair.
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }
}
