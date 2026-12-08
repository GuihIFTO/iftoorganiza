<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

#[Fillable(['google_id', 'name', 'email'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Cria a conta, se ainda não existir. Só o login chama este método: assim uma
     * conta excluída não volta sozinha. Só usar com dados de um login já conferido.
     */
    public static function register(array $claims): self
    {
        $user = self::firstOrCreate(
            ['google_id' => $claims['sub']],
            ['name' => $claims['name'] ?? $claims['email'], 'email' => $claims['email']],
        );

        // Conta nova recebe as tarefas enviadas para todos que ainda estão no prazo.
        if ($user->wasRecentlyCreated) {
            SharedTask::query()->whereDate('due_date', '>=', today())->get()
                ->each(fn (SharedTask $task) => $task->copyTo($user));
        }

        return $user;
    }

    public function isAdmin(): bool
    {
        return self::isAdminEmail($this->email);
    }

    /** Só usar com e-mail que veio de um login do Google já conferido. */
    public static function isAdminEmail(string $email): bool
    {
        $email = Str::lower($email);
        $listed = array_map(trim(...), explode(',', Str::lower((string) config('admin.emails'))));

        return in_array(Str::afterLast($email, '@'), config('admin.domains'), true)
            || in_array($email, array_filter($listed), true);
    }
}
