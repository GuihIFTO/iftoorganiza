<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return self::taskRules();
    }

    /** Regras de uma tarefa, usadas no cadastro, na edição e na importação. */
    public static function taskRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'subject' => ['required', 'string', 'max:60'],
            'dueDate' => ['required', 'date_format:Y-m-d'],
            'completed' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Preencha título, disciplina e prazo de entrega.',
            'max' => 'Confira o tamanho dos campos e tente novamente.',
            'date_format' => 'Informe um prazo válido.',
        ];
    }

    /** Converte os nomes usados na tela para as colunas do banco. */
    public static function toColumns(array $data): array
    {
        $columns = [
            'title' => $data['title'],
            'subject' => $data['subject'],
            'due_date' => $data['dueDate'],
        ];

        if (array_key_exists('completed', $data)) {
            $columns['completed'] = (bool) $data['completed'];
        }

        return $columns;
    }
}
