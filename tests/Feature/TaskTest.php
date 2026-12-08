<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\FakesGoogleLogin;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use FakesGoogleLogin, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeGoogle();
        // Só administradores criam, editam e excluem; a conta padrão destes testes é uma.
        config(['admin.emails' => 'aluno@estudante.ifto.edu.br']);
    }

    public function test_quem_nao_e_administrador_so_consulta_e_conclui(): void
    {
        config(['admin.emails' => '']);
        $user = User::factory()->create(['google_id' => 'usuario-1']);
        $task = Task::factory()->for($user)->create(['title' => 'Prova', 'completed' => false]);
        $headers = ['Origin' => self::ORIGIN];

        $this->signedIn()->postJson('/api/tasks', $this->data(), $headers)->assertForbidden();
        $this->signedIn()->postJson('/api/tasks/import', ['tasks' => [['id' => 'x', ...$this->data()]]], $headers)->assertForbidden();
        $this->signedIn()->deleteJson("/api/tasks/{$task->id}", [], $headers)->assertForbidden();
        $this->signedIn()->deleteJson('/api/tasks/completed', [], $headers)->assertForbidden();

        $this->signedIn()->putJson("/api/tasks/{$task->id}", $this->data(['title' => 'Outro título', 'completed' => true]), $headers)
            ->assertOk()->assertJson(['title' => 'Prova', 'completed' => true]);

        $this->assertDatabaseCount('tasks', 1);
        $this->signedIn()->getJson('/api/tasks')->assertOk()->assertJsonCount(1);
    }

    public function test_sem_login_a_api_recusa_o_acesso(): void
    {
        $this->getJson('/api/tasks')->assertStatus(401);
        $this->postJson('/api/tasks', $this->data(), ['Origin' => self::ORIGIN])->assertStatus(401);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_conta_de_fora_do_ifto_nao_cria_usuario(): void
    {
        $this->signedIn(['email' => 'pessoa@gmail.com', 'hd' => null])->getJson('/api/tasks')->assertStatus(401);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_primeiro_acesso_cadastra_o_usuario_uma_unica_vez(): void
    {
        $this->signedIn()->getJson('/api/tasks')->assertOk()->assertExactJson([]);
        $this->signedIn(['name' => 'Nome Novo'])->getJson('/api/tasks')->assertOk();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['google_id' => 'usuario-1', 'name' => 'Nome Novo']);
    }

    public function test_cadastrar_editar_concluir_e_excluir(): void
    {
        $id = $this->signedIn()->postJson('/api/tasks', $this->data(), ['Origin' => self::ORIGIN])
            ->assertCreated()
            ->assertJson(['title' => 'Trabalho de pesquisa', 'subject' => 'Banco de Dados', 'dueDate' => '2026-12-10', 'completed' => false])
            ->json('id');

        $this->signedIn()->putJson("/api/tasks/$id", $this->data(['title' => 'Trabalho revisado', 'completed' => true]), ['Origin' => self::ORIGIN])
            ->assertOk()->assertJson(['title' => 'Trabalho revisado', 'completed' => true]);
        $this->assertDatabaseHas('tasks', ['id' => $id, 'title' => 'Trabalho revisado', 'completed' => true]);

        // Editar sem informar a situação não reabre a tarefa.
        $this->signedIn()->putJson("/api/tasks/$id", $this->data(), ['Origin' => self::ORIGIN])
            ->assertJson(['completed' => true]);

        $this->signedIn()->deleteJson("/api/tasks/$id", [], ['Origin' => self::ORIGIN])->assertNoContent();
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_lista_vem_ordenada_pelo_prazo(): void
    {
        $user = User::factory()->create(['google_id' => 'usuario-1']);
        Task::factory()->for($user)->create(['title' => 'Depois', 'due_date' => '2026-12-20']);
        Task::factory()->for($user)->create(['title' => 'Antes', 'due_date' => '2026-12-05']);

        $this->signedIn()->getJson('/api/tasks')
            ->assertOk()->assertJsonPath('0.title', 'Antes')->assertJsonPath('1.title', 'Depois');
    }

    public function test_um_usuario_nao_alcanca_as_tarefas_de_outro(): void
    {
        $other = Task::factory()->create(['title' => 'Tarefa de outra pessoa', 'completed' => true]);

        $this->signedIn()->getJson('/api/tasks')->assertExactJson([]);
        $this->signedIn()->putJson("/api/tasks/{$other->id}", $this->data(), ['Origin' => self::ORIGIN])->assertNotFound();
        $this->signedIn()->deleteJson("/api/tasks/{$other->id}", [], ['Origin' => self::ORIGIN])->assertNotFound();
        $this->signedIn()->deleteJson('/api/tasks/completed', [], ['Origin' => self::ORIGIN])->assertJson(['removed' => 0]);

        $this->assertDatabaseHas('tasks', ['id' => $other->id, 'title' => 'Tarefa de outra pessoa']);
    }

    public function test_o_dono_da_tarefa_nao_pode_ser_escolhido_pelo_navegador(): void
    {
        $other = User::factory()->create();

        $this->signedIn()->postJson('/api/tasks', $this->data(['user_id' => $other->id]), ['Origin' => self::ORIGIN])->assertCreated();

        $this->assertSame(0, $other->tasks()->count());
    }

    public function test_limpar_concluidas_mantem_as_pendentes(): void
    {
        $user = User::factory()->create(['google_id' => 'usuario-1']);
        Task::factory()->for($user)->count(2)->create(['completed' => true]);
        $pending = Task::factory()->for($user)->create();

        $this->signedIn()->deleteJson('/api/tasks/completed', [], ['Origin' => self::ORIGIN])->assertJson(['removed' => 2]);

        $this->assertSame([$pending->id], $user->tasks()->pluck('id')->all());
    }

    public function test_numero_de_tarefa_invalido_responde_nao_encontrado(): void
    {
        foreach (['99999999999999999999', 'abc'] as $id) {
            $this->signedIn()->deleteJson("/api/tasks/$id", [], ['Origin' => self::ORIGIN])->assertNotFound();
        }
    }

    #[DataProvider('dadosInvalidos')]
    public function test_dados_invalidos_nao_sao_salvos(array $changes): void
    {
        $this->signedIn()->postJson('/api/tasks', $this->data($changes), ['Origin' => self::ORIGIN])->assertStatus(422);

        $this->assertDatabaseCount('tasks', 0);
    }

    public static function dadosInvalidos(): array
    {
        return [
            'sem título' => [['title' => '   ']],
            'título longo demais' => [['title' => str_repeat('a', 101)]],
            'disciplina longa demais' => [['subject' => str_repeat('a', 61)]],
            'data impossível' => [['dueDate' => '2026-02-30']],
            'situação inválida' => [['completed' => 'talvez']],
        ];
    }

    public function test_pedido_de_outro_site_nao_altera_dados(): void
    {
        $this->signedIn()->postJson('/api/tasks', $this->data(), ['Origin' => 'https://site-falso.example'])->assertStatus(403);
        $this->signedIn()->postJson('/api/tasks', $this->data())->assertStatus(403);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_importacao_nao_duplica_e_ignora_itens_com_defeito(): void
    {
        $tasks = [
            ['id' => 'antiga-1', ...$this->data(['completed' => true])],
            ['id' => 'antiga-2', ...$this->data(['title' => ''])],
            'texto solto',
        ];

        $this->signedIn()->postJson('/api/tasks/import', ['tasks' => $tasks], ['Origin' => self::ORIGIN])
            ->assertOk()->assertExactJson(['imported' => 1, 'skipped' => 2]);
        $this->signedIn()->postJson('/api/tasks/import', ['tasks' => $tasks], ['Origin' => self::ORIGIN])
            ->assertExactJson(['imported' => 0, 'skipped' => 2]);

        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', ['imported_id' => 'antiga-1', 'completed' => true]);
    }

    private function signedIn(array $claims = []): static
    {
        return $this->withCredentials()->withUnencryptedCookie(self::SESSION, $this->token($claims));
    }

    private function data(array $changes = []): array
    {
        return array_merge([
            'title' => 'Trabalho de pesquisa',
            'subject' => 'Banco de Dados',
            'dueDate' => '2026-12-10',
        ], $changes);
    }
}
