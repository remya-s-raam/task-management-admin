<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),

            'assigned_to' => User::factory()->state([
                'role' => UserRole::USER->value,
            ]),

            'created_by' => function (array $attributes) {
                return Project::findOrFail(
                    $attributes['project_id']
                )->created_by;
            },

            'title' => fake()->sentence(4),

            'description' => fake()->paragraph(),

            'status' => TaskStatus::PENDING->value,

            'priority' => TaskPriority::MEDIUM->value,

            'due_date' => now()->addDays(7),
        ];
    }

    public function pastDue(): static
    {
        return $this->state(fn (array $attributes) => [
            'due_date' => now()->subDays(2),
            'status' => TaskStatus::PENDING->value,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TaskStatus::DONE->value,
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'due_date' => now()->subDays(2),
            'status' => TaskStatus::OVERDUE->value,
        ]);
    }
}