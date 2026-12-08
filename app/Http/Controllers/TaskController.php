<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Http\Resources\TaskResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

/** Todas as consultas partem de $request->user()->tasks(): cada conta só alcança as próprias tarefas. */
class TaskController extends Controller
{
    private const IMPORT_LIMIT = 500;

    public function index(Request $request): AnonymousResourceCollection
    {
        return TaskResource::collection(
            $request->user()->tasks()->orderBy('due_date')->orderBy('id')->get(),
        );
    }

    public function store(TaskRequest $request): JsonResponse
    {
        $task = $request->user()->tasks()->create(TaskRequest::toColumns($request->validated()));

        return (new TaskResource($task))->response()->setStatusCode(201);
    }

    public function update(TaskRequest $request, string $task): TaskResource
    {
        $record = $request->user()->tasks()->findOrFail($task);
        $changes = TaskRequest::toColumns($request->validated());

        // Quem não é administrador só marca como concluída ou pendente.
        if (! $request->user()->isAdmin()) {
            $changes = Arr::only($changes, 'completed');
        }

        $record->update($changes);

        return new TaskResource($record);
    }

    public function destroy(Request $request, string $task): Response
    {
        $request->user()->tasks()->findOrFail($task)->delete();

        return response()->noContent();
    }

    public function destroyCompleted(Request $request): JsonResponse
    {
        return response()->json([
            'removed' => $request->user()->tasks()->where('completed', true)->delete(),
        ]);
    }

    /** Traz para o banco as tarefas que a versão anterior guardava no navegador. */
    public function import(Request $request): JsonResponse
    {
        $request->validate(['tasks' => ['required', 'array', 'max:'.self::IMPORT_LIMIT]]);

        $imported = 0;
        $skipped = 0;

        foreach ($request->input('tasks') as $item) {
            $rules = [...TaskRequest::taskRules(), 'id' => ['required', 'string', 'max:64']];
            $validator = Validator::make(is_array($item) ? $item : [], $rules);

            // Um item com defeito não impede a importação dos demais.
            if ($validator->fails()) {
                $skipped++;

                continue;
            }

            $data = $validator->validated();
            $task = $request->user()->tasks()->firstOrCreate(
                ['imported_id' => $data['id']],
                TaskRequest::toColumns($data),
            );
            $imported += $task->wasRecentlyCreated ? 1 : 0;
        }

        return response()->json(['imported' => $imported, 'skipped' => $skipped]);
    }
}
