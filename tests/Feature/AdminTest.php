<?php

namespace Tests\Feature;

use App\Models\SharedTask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesGoogleLogin;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use FakesGoogleLogin, RefreshDatabase;

    private const PROFESSOR = ['sub' => 'professor-1', 'email' => 'professor@ifto.edu.br', 'hd' => 'ifto.edu.br'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeGoogle();
        config(['admin.emails' => '']);
    }

    public function test_aluno_nao_usa_o_painel_de_administrador(): void
    {
        $other = Task::factory()->create();

        $this->signedIn()->getJson('/api/session')->assertJson(['admin' => false]);
        $this->signedIn()->getJson('/api/admin/users')->assertForbidden();
        $this->signedIn()->getJson("/api/admin/users/{$other->user_id}/tasks")->assertForbidden();
        $this->signedIn()->deleteJson("/api/admin/users/{$other->user_id}", [], ['Origin' => self::ORIGIN])->assertForbidden();
        $this->signedIn()->postJson('/api/admin/tasks', $this->data(), ['Origin' => self::ORIGIN])->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $other->id]);
        $this->assertDatabaseCount('shared_tasks', 0);
    }

    public function test_sem_login_o_painel_recusa_o_acesso(): void
    {
        $this->getJson('/api/admin/users')->assertUnauthorized();
    }

    public function test_professor_ve_usuarios_com_a_contagem_de_tarefas(): void
    {
        $student = User::factory()->create(['name' => 'Aluna', 'email' => 'aluna@estudante.ifto.edu.br']);
        Task::factory()->for($student)->count(2)->create();
        Task::factory()->for($student)->create(['completed' => true]);

        $this->signedIn(self::PROFESSOR)->getJson('/api/session')->assertJson(['admin' => true]);
        $this->signedIn(self::PROFESSOR)->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['email' => 'aluna@estudante.ifto.edu.br', 'admin' => false, 'total' => 3, 'completed' => 1]);
        $this->signedIn(self::PROFESSOR)->getJson("/api/admin/users/{$student->id}/tasks")
            ->assertOk()->assertJsonCount(3);
    }

    public function test_email_listado_tambem_e_administrador(): void
    {
        config(['admin.emails' => 'outro@estudante.ifto.edu.br, Aluno@Estudante.IFTO.edu.br']);

        $this->signedIn()->getJson('/api/session')->assertJson(['admin' => true]);
        $this->signedIn()->getJson('/api/admin/users')->assertOk();
    }

    public function test_excluir_usuario_apaga_as_tarefas_dele(): void
    {
        $task = Task::factory()->create();

        $this->signedIn(self::PROFESSOR)->deleteJson("/api/admin/users/{$task->user_id}", [], ['Origin' => self::ORIGIN])
            ->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $task->user_id]);
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_quem_foi_excluido_so_volta_se_entrar_de_novo(): void
    {
        $token = $this->token();
        $this->signedIn()->getJson('/api/tasks')->assertOk();
        $id = User::query()->where('google_id', 'usuario-1')->sole()->id;
        $this->signedIn(self::PROFESSOR)->deleteJson("/api/admin/users/{$id}", [], ['Origin' => self::ORIGIN])
            ->assertNoContent();

        // A página é recarregada com o mesmo login de antes, sem entrar de novo.
        $this->withUnencryptedCookie(self::SESSION, $token);
        $this->getJson('/api/tasks')->assertUnauthorized();
        $this->getJson('/api/session')->assertUnauthorized();
        $this->get('/')->assertStatus(303)->assertHeader('Location', '/entrar');
        $this->get('/entrar')->assertOk();
        $this->assertDatabaseMissing('users', ['google_id' => 'usuario-1']);

        $this->signedIn()->getJson('/api/tasks')->assertOk();
        $this->assertDatabaseHas('users', ['google_id' => 'usuario-1']);
    }

    public function test_conta_de_administrador_nao_pode_ser_excluida(): void
    {
        $admin = User::factory()->create(['email' => 'direcao@ifto.edu.br']);

        $this->signedIn(self::PROFESSOR)->deleteJson("/api/admin/users/{$admin->id}", [], ['Origin' => self::ORIGIN])
            ->assertStatus(422);

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_tarefa_para_todos_chega_a_quem_ja_tem_conta_e_a_quem_entrar_depois(): void
    {
        $student = User::factory()->create(['email' => 'aluna@estudante.ifto.edu.br']);

        // São duas contas: a da aluna e a do próprio professor, criada no login.
        $this->signedIn(self::PROFESSOR)->postJson('/api/admin/tasks', $this->data(), ['Origin' => self::ORIGIN])
            ->assertCreated()->assertExactJson(['users' => 2]);
        SharedTask::create(['title' => 'Prova antiga', 'subject' => 'Redes', 'due_date' => today()->subDay()]);

        $this->assertSame(['Prova de recuperação'], $student->tasks()->pluck('title')->all());
        $this->signedIn()->getJson('/api/tasks')
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.title', 'Prova de recuperação');
    }

    public function test_administrador_remove_uma_tarefa_enviada_de_todas_as_listas(): void
    {
        $student = User::factory()->create(['email' => 'aluna@estudante.ifto.edu.br']);
        $own = Task::factory()->for($student)->create();
        $this->signedIn(self::PROFESSOR)->postJson('/api/admin/tasks', $this->data(), ['Origin' => self::ORIGIN])->assertCreated();

        $id = $this->signedIn(self::PROFESSOR)->getJson('/api/admin/tasks')
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.title', 'Prova de recuperação')->json('0.id');
        $this->signedIn()->deleteJson("/api/admin/tasks/$id", [], ['Origin' => self::ORIGIN])->assertForbidden();
        $this->signedIn(self::PROFESSOR)->deleteJson("/api/admin/tasks/$id", [], ['Origin' => self::ORIGIN])->assertNoContent();

        $this->assertDatabaseCount('shared_tasks', 0);
        $this->assertSame([$own->id], Task::query()->pluck('id')->all());
    }

    public function test_pedido_de_outro_site_nao_envia_tarefa(): void
    {
        $this->signedIn(self::PROFESSOR)->postJson('/api/admin/tasks', $this->data(), ['Origin' => 'https://site-falso.example'])
            ->assertForbidden();

        $this->assertDatabaseCount('shared_tasks', 0);
    }

    private function data(): array
    {
        return [
            'title' => 'Prova de recuperação',
            'subject' => 'Banco de Dados',
            'dueDate' => today()->addWeek()->format('Y-m-d'),
        ];
    }
}
