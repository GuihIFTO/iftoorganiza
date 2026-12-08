<?php

namespace Tests\Feature;

use App\Services\GoogleIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\FakesGoogleLogin;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use FakesGoogleLogin, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeGoogle();
    }

    public function test_visitante_e_enviado_para_o_login_com_caminho_relativo(): void
    {
        $this->get('/')->assertStatus(303)->assertHeader('Location', '/entrar');
        $this->get('/api/session')->assertStatus(401);
    }

    public function test_tela_de_login_entrega_nonce_no_cookie_e_na_pagina(): void
    {
        $response = $this->get('/entrar')->assertOk()
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups')
            ->assertSee('data-client-id="'.self::CLIENT_ID.'"', false)
            ->assertSee('@estudante.ifto.edu.br');

        $cookie = $response->getCookie(self::NONCE, false);

        $this->assertTrue($cookie->isSecure());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('/', $cookie->getPath());
        $this->assertNull($cookie->getDomain());
        $this->assertSame('lax', $cookie->getSameSite());
        $response->assertSee('data-nonce="'.$cookie->getValue().'"', false);
    }

    public function test_conta_do_ifto_entra_e_acessa_o_painel(): void
    {
        $token = $this->token();

        $response = $this->login($token)->assertStatus(204);
        $this->assertSame($token, $response->getCookie(self::SESSION, false)->getValue());

        $this->withUnencryptedCookie(self::SESSION, $token)->get('/')
            ->assertOk()->assertSee('Suas tarefas');
        $this->withUnencryptedCookie(self::SESSION, $token)->get('/entrar')
            ->assertStatus(303)->assertHeader('Location', '/');
        $this->withCredentials()->withUnencryptedCookie(self::SESSION, $token)->getJson('/api/session')
            ->assertOk()->assertExactJson(['id' => 'usuario-1', 'name' => 'Estudante Teste', 'picture' => null, 'admin' => false]);
    }

    #[DataProvider('tokensRecusados')]
    public function test_token_invalido_e_recusado(array $claims): void
    {
        $this->login($this->token($claims))->assertStatus(401)->assertCookieMissing(self::SESSION);
    }

    public static function tokensRecusados(): array
    {
        return [
            'vencido' => [['exp' => 1]],
            'outro aplicativo' => [['aud' => 'outro.apps.googleusercontent.com']],
            'outro emissor' => [['iss' => 'https://exemplo.com']],
            'nonce diferente' => [['nonce' => 'outro-nonce']],
        ];
    }

    public function test_cookie_de_sessao_vale_bem_menos_que_o_token_do_google(): void
    {
        $response = $this->login($this->token(['exp' => time() + 7200]))->assertStatus(204);

        $expira = $response->getCookie(self::SESSION, false)->getExpiresTime();
        $this->assertEqualsWithDelta(time() + GoogleIdentity::SESSION_MAX_AGE, $expira, 5);
    }

    /** Se o valor do cookie for copiado de outro jeito (fora do navegador), serve por pouco tempo. */
    public function test_sessao_antiga_e_recusada_mesmo_sem_o_token_do_google_vencer(): void
    {
        $token = $this->token(['iat' => time() - GoogleIdentity::SESSION_MAX_AGE - 1, 'exp' => time() + 3600]);

        $this->withCredentials()->withUnencryptedCookie(self::SESSION, $token)->getJson('/api/session')
            ->assertStatus(401);
        $this->withUnencryptedCookie(self::SESSION, $token)->get('/')->assertStatus(303);
    }

    #[DataProvider('contasDeFora')]
    public function test_conta_fora_do_ifto_e_recusada(array $claims): void
    {
        $this->login($this->token($claims))->assertStatus(403)->assertCookieMissing(self::SESSION);
    }

    public static function contasDeFora(): array
    {
        return [
            'gmail comum' => [['email' => 'aluno@gmail.com', 'hd' => null]],
            'domínio parecido' => [['email' => 'aluno@falsoifto.edu.br', 'hd' => 'falsoifto.edu.br']],
            'e-mail sem verificação' => [['email_verified' => false]],
        ];
    }

    public function test_assinatura_adulterada_e_recusada(): void
    {
        [$header, , $signature] = explode('.', $this->token());
        [, $payload] = explode('.', $this->token(['sub' => 'invasor']));

        $this->login("$header.$payload.$signature")->assertStatus(401);
        $this->withUnencryptedCookie(self::SESSION, "$header.$payload.$signature")->get('/')->assertStatus(303);
    }

    public function test_envio_de_outra_origem_e_bloqueado(): void
    {
        $this->login($this->token(), 'https://site-falso.example')->assertStatus(403);
        $this->post('/api/logout', [], ['Origin' => 'https://site-falso.example'])->assertStatus(403);
    }

    public function test_sair_apaga_a_sessao(): void
    {
        $response = $this->post('/api/logout', [], ['Origin' => self::ORIGIN])
            ->assertStatus(303)->assertHeader('Location', '/entrar');

        $this->assertLessThan(time(), $response->getCookie(self::SESSION, false)->getExpiresTime());
    }

    public function test_sem_client_id_o_app_avisa_que_nao_esta_configurado(): void
    {
        config(['services.google.client_id' => '']);

        $this->get('/entrar')->assertStatus(503);
    }

    public function test_politica_de_privacidade_e_publica(): void
    {
        $this->get('/privacidade')->assertOk()->assertSee('Política de privacidade');
    }

    private function login(string $token, string $origin = self::ORIGIN)
    {
        return $this->withCredentials()->withUnencryptedCookie(self::NONCE, 'nonce-1')
            ->postJson('/api/login', ['credential' => $token], ['Origin' => $origin]);
    }
}
