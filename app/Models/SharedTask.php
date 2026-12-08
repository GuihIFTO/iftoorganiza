<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Tarefa que um administrador enviou para todos. Cada conta recebe uma cópia própria. */
#[Fillable(['title', 'subject', 'due_date'])]
class SharedTask extends Model
{
    protected function casts(): array
    {
        return ['due_date' => 'date:Y-m-d'];
    }

    /** Quem recebe pode concluir, editar ou apagar a sua cópia sem afetar as outras. */
    public function copyTo(User $user): void
    {
        $user->tasks()->firstOrCreate(
            ['imported_id' => "admin:{$this->id}"],
            ['title' => $this->title, 'subject' => $this->subject, 'due_date' => $this->due_date],
        );
    }
}
