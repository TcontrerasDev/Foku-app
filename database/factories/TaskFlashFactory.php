<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\TaskFlash;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskFlash>
 */
class TaskFlashFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'status' => TaskStatus::Pending,
            'is_important' => fake()->boolean(),
            'is_urgent' => fake()->boolean(),
            'due_date' => fake()->optional()->date(),
            'completed_at' => null,
        ];
    }

    /**
     * Indicate that the task flash is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TaskStatus::Completed,
            'completed_at' => now(),
        ]);
    }
}
