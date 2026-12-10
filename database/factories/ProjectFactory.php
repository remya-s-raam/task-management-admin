<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3),

            'description' => fake()->paragraph(),

            'created_by' => User::factory()->state([
                'role' => UserRole::ADMIN->value,
            ]),
        ];
    }
}