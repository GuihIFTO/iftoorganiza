<?php

namespace Tests\Feature;

use Tests\Concerns\FakesGoogleLogin;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use FakesGoogleLogin;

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
            $this->assertStringContainsString("script-src 'self' https://accounts.google.com/gsi/client;", $policy);
        }
    }

    public function test_a_api_nao_libera_outros_sites(): void
    {
        $this->get('/api/tasks', ['Origin' => 'https://site-falso.example'])
            ->assertHeaderMissing('Access-Control-Allow-Origin');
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
