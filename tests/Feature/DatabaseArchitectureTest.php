<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_has_default_user_role(): void
    {
        $user = User::factory()->create();

        $this->assertSame(
            UserRole::USER,
            $user->fresh()->role
        );
    }

    public function test_task_relationships_are_valid(): void
    {
        $task = Task::factory()->create();

        $this->assertNotNull($task->project);
        $this->assertNotNull($task->assignee);
        $this->assertNotNull($task->creator);

        $this->assertTrue(
            $task->creator->isAdmin()
        );

        $this->assertTrue(
            $task->assignee->isUser()
        );
    }

    public function test_past_due_scope_excludes_completed_tasks(): void
    {
        $pastDue = Task::factory()->pastDue()->create();

        $completed = Task::factory()->completed()->create([
            'due_date' => now()->subDays(3),
        ]);

        $results = Task::pastDue()->pluck('id');

        $this->assertTrue(
            $results->contains($pastDue->id)
        );

        $this->assertFalse(
            $results->contains($completed->id)
        );
    }

    public function test_overdue_task_cannot_return_to_in_progress(): void
    {
        $this->assertFalse(
            TaskStatus::OVERDUE->canTransitionTo(
                TaskStatus::IN_PROGRESS
            )
        );
    }

    public function test_overdue_task_can_transition_to_closed(): void
    {
        $this->assertTrue(
            TaskStatus::OVERDUE->canTransitionTo(
                TaskStatus::CLOSED
            )
        );
    }

    public function test_user_role_is_not_mass_assignable(): void
    {
        $this->assertFalse(
            (new User())->isFillable('role')
        );
    }
}