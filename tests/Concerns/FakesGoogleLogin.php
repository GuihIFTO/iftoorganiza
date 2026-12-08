<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Http;

/** Usa uma chave RSA gerada no próprio teste no lugar dos certificados do Google. */
trait FakesGoogleLogin
{
    private const CLIENT_ID = 'teste-123.apps.googleusercontent.com';

    private const ORIGIN = 'https://iftoorganiza.infinityfree.io';

    private const SESSION = '__Host-ifto-session';

    private const NONCE = '__Host-ifto-nonce';

    private static $privateKey;

    private static string $publicKey;

    protected function fakeGoogle(): void
    {
        if (! self::$privateKey) {
            self::$privateKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            self::$publicKey = openssl_pkey_get_details(self::$privateKey)['key'];
        }

        config(['services.google.client_id' => self::CLIENT_ID, 'app.url' => self::ORIGIN]);

        Http::preventStrayRequests();
        Http::fake(['www.googleapis.com/*' => Http::response(
            ['chave-1' => self::$publicKey], 200, ['Cache-Control' => 'public, max-age=3600'],
        )]);
    }

    /** Entra de verdade pelo /api/login, que cria a conta, e guarda o cookie para o próximo pedido. */
    private function signedIn(array $claims = []): static
    {
        $token = $this->token($claims);

        $this->withCredentials()->withUnencryptedCookie(self::NONCE, 'nonce-1')
            ->postJson('/api/login', ['credential' => $token], ['Origin' => self::ORIGIN]);

        return $this->withUnencryptedCookie(self::SESSION, $token);
    }

    private function token(array $changes = []): string
    {
        $claims = array_merge([
            'iss' => 'https://accounts.google.com',
            'aud' => self::CLIENT_ID,
            'sub' => 'usuario-1',
            'name' => 'Estudante Teste',
            'email' => 'aluno@estudante.ifto.edu.br',
            'email_verified' => true,
            'hd' => 'estudante.ifto.edu.br',
            'nonce' => 'nonce-1',
            'iat' => time(),
            'exp' => time() + 3600,
        ], $changes);

        $encode = fn (string $value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $content = $encode(json_encode(['alg' => 'RS256', 'kid' => 'chave-1'])).'.'.$encode(json_encode($claims));
        openssl_sign($content, $signature, self::$privateKey, OPENSSL_ALGO_SHA256);

        return $content.'.'.$encode($signature);
    }
}
