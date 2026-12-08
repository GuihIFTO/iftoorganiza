<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\FakesGoogleLogin;
use Tests\TestCase;

class TurnstileTest extends TestCase
{
    use FakesGoogleLogin, RefreshDatabase;

    private const VERIFY = 'challenges.cloudflare.com/*';

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeGoogle();
        config(['services.turnstile.site_key' => 'chave-publica', 'services.turnstile.secret_key' => 'chave-secreta']);
    }

    public function test_sem_concluir_o_widget_o_servidor_recusa_o_login(): void
    {
        $this->login()->assertStatus(422)->assertCookieMissing(self::SESSION)
            ->assertJson(['message' => 'Complete a verificação antes de entrar.']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_codigo_recusado_pela_cloudflare_nao_entra(): void
    {
        Http::fake([self::VERIFY => Http::response(['success' => false])]);

        $this->login('codigo-falso')->assertStatus(422)->assertCookieMissing(self::SESSION);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_sem_resposta_da_cloudflare_o_login_e_recusado(): void
    {
        Http::fake([self::VERIFY => Http::response('', 500)]);

        $this->login('codigo')->assertStatus(422)->assertCookieMissing(self::SESSION);
    }

    public function test_widget_concluido_entra(): void
    {
        Http::fake([self::VERIFY => Http::response(['success' => true])]);

        $this->login('codigo-valido')->assertStatus(204);

        $this->assertDatabaseCount('users', 1);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'siteverify')
            && $request['secret'] === 'chave-secreta' && $request['response'] === 'codigo-valido');
    }

    public function test_tela_de_login_mostra_o_widget_so_quando_ha_chaves(): void
    {
        $this->get('/entrar')->assertOk()->assertSee('data-sitekey="chave-publica"', false)
            ->assertDontSee('chave-secreta');

        config(['services.turnstile.secret_key' => '']);

        $this->get('/entrar')->assertOk()->assertDontSee('cf-turnstile', false);
    }

    private function login(?string $turnstile = null)
    {
        return $this->withCredentials()->withUnencryptedCookie(self::NONCE, 'nonce-1')->postJson(
            '/api/login',
            array_filter(['credential' => $this->token(), 'turnstile' => $turnstile]),
            ['Origin' => self::ORIGIN],
        );
    }
}
