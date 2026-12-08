<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\SharedTask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Painel do administrador. O acesso é controlado pelo middleware EnsureAdmin. */
class AdminController extends Controller
{
    public function users(): JsonResponse
    {
        $users = User::query()
            ->withCount(['tasks', 'tasks as completed_count' => fn ($query) => $query->where('completed', true)])
            ->orderBy('name')
            ->get();

        return response()->json($users->map(fn (User $user) => [
            'id' => (string) $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'admin' => $user->isAdmin(),
            'total' => (int) $user->tasks_count,
            'completed' => (int) $user->completed_count,
        ]));
    }

    public function userTasks(string $user): AnonymousResourceCollection
    {
        return TaskResource::collection(
            User::findOrFail($user)->tasks()->orderBy('due_date')->orderBy('id')->get(),
        );
    }

    /** Apaga a conta e as tarefas. Se a pessoa entrar de novo, começa uma conta vazia. */
    public function destroyUser(string $user): Response|JsonResponse
    {
        $record = User::findOrFail($user);

        if ($record->isAdmin()) {
            return response()->json(['message' => 'Contas de administrador não podem ser excluídas.'], 422);
        }

        DB::transaction(function () use ($record) {
            $record->tasks()->delete();
            $record->delete();
        });

        return response()->noContent();
    }

    public function sharedTasks(): JsonResponse
    {
        return response()->json(SharedTask::query()->orderByDesc('id')->get()->map(fn (SharedTask $task) => [
            'id' => (string) $task->id,
            'title' => $task->title,
            'subject' => $task->subject,
            'dueDate' => $task->due_date->format('Y-m-d'),
        ]));
    }

    /** Desfaz um envio: tira a tarefa da lista de todos. */
    public function destroyShared(string $task): Response
    {
        $shared = SharedTask::findOrFail($task);

        DB::transaction(function () use ($shared) {
            Task::query()->where('imported_id', "admin:{$shared->id}")->delete();
            $shared->delete();
        });

        return response()->noContent();
    }

    /** Envia uma tarefa para todas as contas, inclusive as criadas depois, até o prazo. */
    public function storeForAll(TaskRequest $request): JsonResponse
    {
        $total = DB::transaction(function () use ($request) {
            $shared = SharedTask::create(Arr::except(TaskRequest::toColumns($request->validated()), 'completed'));
            $users = User::all();
            $users->each(fn (User $user) => $shared->copyTo($user));

            return $users->count();
        });

        return response()->json(['users' => $total], 201);
    }
}
