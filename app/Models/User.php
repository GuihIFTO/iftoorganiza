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
