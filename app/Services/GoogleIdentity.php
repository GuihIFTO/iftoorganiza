<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Valida o token de login do Google e confere se a conta é do IFTO. */
class GoogleIdentity
{
    private const CERTS_URL = 'https://www.googleapis.com/oauth2/v1/certs';

    private const CERTS_CACHE_KEY = 'google-certs';

    private const IFTO_DOMAIN = '/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)*ifto\.edu\.br$/iD';

    // O Google libera o token por até 1h, mas a sessão aqui vale bem menos: se alguém
    // copiar o valor desse cookie de outro jeito que não seja o navegador (um vírus, um
    // aparelho destrancado), o tempo em que esse valor continua servindo é curto.
    public const SESSION_MAX_AGE = 1200;

    /** Retorna os dados do token somente se a assinatura e a validade conferirem. */
    public function verify(mixed $token): ?array
    {
        if (! is_string($token) || strlen($token) > 3800 || ! preg_match('/^[\w-]+\.[\w-]+\.[\w-]+$/D', $token)) {
            return null;
        }

        try {
            [$header, $payload, $signature] = explode('.', $token);
            $meta = json_decode($this->decode($header), true);
            $claims = json_decode($this->decode($payload), true);

            if (! is_array($meta) || ! is_array($claims)
                || ($meta['alg'] ?? null) !== 'RS256'
                || ! is_string($meta['kid'] ?? null)
                || ($claims['aud'] ?? null) !== config('services.google.client_id')
                || ! in_array($claims['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true)
                || ! (is_int($claims['exp'] ?? null) || is_float($claims['exp'] ?? null))
                || $claims['exp'] <= time()
                || ! is_string($claims['sub'] ?? null) || $claims['sub'] === '') {
                return null;
            }

            $certificate = $this->certificates()[$meta['kid']] ?? null;

            if (! is_string($certificate)) {
                return null;
            }

            $valid = openssl_verify("$header.$payload", $this->decode($signature), $certificate, OPENSSL_ALGO_SHA256);

            return $valid === 1 ? $claims : null;
        } catch (Throwable $error) {
            report($error);

            return null;
        }
    }

    public function isInstitutional(?array $claims): bool
    {
        $email = $claims['email'] ?? null;
        $hostedDomain = $claims['hd'] ?? null;

        if (($claims['email_verified'] ?? null) !== true || ! is_string($email) || ! is_string($hostedDomain)) {
            return false;
        }

        $parts = explode('@', $email);

        return preg_match(self::IFTO_DOMAIN, $hostedDomain) === 1
            && preg_match(self::IFTO_DOMAIN, end($parts)) === 1;
    }

    /**
     * Verdadeiro se o login foi feito há pouco tempo. Limita, por conta própria, até
     * quando o cookie de sessão serve, sem depender só da validade do token do Google.
     */
    public function isFresh(?array $claims): bool
    {
        return is_array($claims) && (is_int($claims['iat'] ?? null) || is_float($claims['iat'] ?? null))
            && (time() - (int) $claims['iat']) <= self::SESSION_MAX_AGE;
    }

    /** Certificados públicos do Google, guardados pelo tempo que o próprio Google indicar. */
    private function certificates(): array
    {
        if ($cached = Cache::get(self::CERTS_CACHE_KEY)) {
            return $cached;
        }

        $response = Http::timeout(10)->get(self::CERTS_URL)->throw();
        $certificates = $response->json();

        preg_match('/max-age=(\d+)/', $response->header('Cache-Control'), $matches);
        Cache::put(self::CERTS_CACHE_KEY, $certificates, (int) ($matches[1] ?? 60));

        return $certificates;
    }

    private function decode(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/'));
    }
}
