<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'subject' => fake()->randomElement(['Matemática', 'Banco de Dados', 'Língua Portuguesa']),
            'due_date' => fake()->dateTimeBetween('now', '+1 month')->format('Y-m-d'),
            'completed' => false,
        ];
    }
}
