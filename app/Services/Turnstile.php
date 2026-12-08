<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/** Verificação da Cloudflare no login. Sem as duas chaves no .env, fica desligada. */
class Turnstile
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** Chave pública do widget, ou nulo quando a verificação está desligada. */
    public static function siteKey(): ?string
    {
        $siteKey = (string) config('services.turnstile.site_key');

        return $siteKey !== '' && (string) config('services.turnstile.secret_key') !== '' ? $siteKey : null;
    }

    /** Confere com a Cloudflare o código que o widget gerou. Cada código vale uma vez. */
    public function passes(mixed $token): bool
    {
        if (! self::siteKey()) {
            return true;
        }

        if (! is_string($token) || $token === '' || strlen($token) > 2048) {
            return false;
        }

        try {
            // Curto de propósito: um pedido com um código inventado não pode prender
            // o servidor por muito tempo esperando a Cloudflare responder.
            return Http::asForm()->timeout(5)->post(self::VERIFY_URL, [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
            ])->json('success') === true;
        } catch (Throwable $error) {
            // Sem resposta da Cloudflare o login é recusado.
            report($error);

            return false;
        }
    }
}
