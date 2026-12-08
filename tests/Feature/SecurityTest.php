<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesGoogleLogin;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use FakesGoogleLogin, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeGoogle();
    }

    public function test_paginas_e_erros_levam_os_cabecalhos_de_seguranca(): void
    {
        foreach (['/entrar', '/privacidade', '/nao-existe', '/api/tasks'] as $path) {
            $response = $this->get($path)
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Strict-Transport-Security', 'max-age=15552000');

            $policy = $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("frame-ancestors 'none'", $policy);
            $this->assertStringContainsString(
                "script-src 'self' https://accounts.google.com/gsi/client https://challenges.cloudflare.com;", $policy,
            );
        }
    }

    public function test_a_api_nao_libera_outros_sites(): void
    {
        $this->get('/api/tasks', ['Origin' => 'https://site-falso.example'])
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_pedidos_demais_de_uma_conta_sao_recusados_sem_afetar_as_outras(): void
    {
        $this->signedIn();

        for ($i = 0; $i < 120; $i++) {
            $this->getJson('/api/tasks')->assertOk();
        }

        $this->getJson('/api/tasks')->assertStatus(429)
            ->assertJson(['message' => 'Muitos pedidos seguidos. Aguarde um minuto.']);
        $this->signedIn(['sub' => 'usuario-2', 'email' => 'outra@estudante.ifto.edu.br'])
            ->getJson('/api/tasks')->assertOk();
    }

    public function test_login_aceita_uma_turma_inteira_e_barra_o_exagero(): void
    {
        $attempt = fn () => $this->postJson('/api/login', ['credential' => 'teste'], ['Origin' => self::ORIGIN]);

        for ($i = 0; $i < 120; $i++) {
            $attempt()->assertStatus(401);
        }

        $attempt()->assertStatus(429);
    }

    public function test_rotas_sem_uso_nao_existem(): void
    {
        $this->get('/up')->assertNotFound();
        $this->get('/storage/qualquer.txt')->assertNotFound();
    }

    // A política de segurança bloqueia script embutido: um deles na página deixaria de funcionar.
    public function test_paginas_nao_tem_script_embutido(): void
    {
        foreach (glob(resource_path('views/*.blade.php')) as $view) {
            $this->assertDoesNotMatchRegularExpression(
                '/<script(?![^>]*\ssrc=)|\son[a-z]+\s*=\s*["\']/i', file_get_contents($view), basename($view),
            );
        }
    }
}
