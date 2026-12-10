<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => UserRole::ADMIN,
        ]);
    }

    private function regularUser(): User
    {
        return User::factory()->create([
            'role' => UserRole::USER,
        ]);
    }

    private function taskPayload(User $user): array
    {
        return [
            'title' => 'Design Homepage',
            'description' => 'Create a responsive homepage.',
            'priority' => 'HIGH',
            'assigned_to' => $user->id,
            'due_date' => now()
                ->addDays(7)
                ->utc()
                ->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    public function test_guest_cannot_view_tasks(): void
    {
        $this->getJson('/api/v1/tasks')
            ->assertUnauthorized();
    }

    public function test_admin_can_create_task(): void
    {
        $admin = $this->admin();
        $user = $this->regularUser();
        $project = Project::factory()->create();

        $this->actingAs($admin, 'web')
            ->postJson(
                '/api/v1/projects/'.$project->id.'/tasks',
                $this->taskPayload($user)
            )
            ->assertCreated()
            ->assertJsonPath('data.status', 'PENDING')
            ->assertJsonPath('data.priority', 'HIGH')
            ->assertJsonPath('data.assigned_to', $user->id)
            ->assertJsonPath('data.creator.id', $admin->id);

        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'assigned_to' => $user->id,
            'created_by' => $admin->id,
            'status' => 'PENDING',
        ]);
    }

    public function test_regular_user_cannot_create_task(): void
    {
        $user = $this->regularUser();
        $project = Project::factory()->create();

        $this->actingAs($user, 'web')
            ->postJson(
                '/api/v1/projects/'.$project->id.'/tasks',
                $this->taskPayload($user)
            )
            ->assertForbidden();

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_task_requires_valid_fields(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->postJson(
                '/api/v1/projects/'.$project->id.'/tasks',
                []
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'title',
                'description',
                'priority',
                'assigned_to',
                'due_date',
            ]);
    }

    public function test_task_cannot_be_assigned_to_admin(): void
    {
        $admin = $this->admin();
        $project = Project::factory()->create();

        $this->actingAs($admin, 'web')
            ->postJson(
                '/api/v1/projects/'.$project->id.'/tasks',
                $this->taskPayload($admin)
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'assigned_to',
            ]);
    }

    public function test_nonexistent_assignee_is_rejected(): void
    {
        $user = $this->regularUser();
        $project = Project::factory()->create();

        $payload = $this->taskPayload($user);
        $payload['assigned_to'] = 999999;

        $this->actingAs($this->admin(), 'web')
            ->postJson(
                '/api/v1/projects/'.$project->id.'/tasks',
                $payload
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'assigned_to',
            ]);
    }

    public function test_past_deadline_is_rejected(): void
    {
        $user = $this->regularUser();
        $project = Project::factory()->create();

        $payload = $this->taskPayload($user);

        $payload['due_date'] = now()
            ->subDay()
            ->utc()
            ->format('Y-m-d\TH:i:s\Z');

        $this->actingAs($this->admin(), 'web')
            ->postJson(
                '/api/v1/projects/'.$project->id.'/tasks',
                $payload
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'due_date',
            ]);
    }

    public function test_initial_status_cannot_be_spoofed(): void
    {
        $user = $this->regularUser();
        $project = Project::factory()->create();

        $payload = $this->taskPayload($user);
        $payload['status'] = 'DONE';

        $this->actingAs($this->admin(), 'web')
            ->postJson(
                '/api/v1/projects/'.$project->id.'/tasks',
                $payload
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_admin_can_view_all_tasks(): void
    {
        Task::factory()->count(3)->create();

        $this->actingAs($this->admin(), 'web')
            ->getJson('/api/v1/tasks')
            ->assertOk()
            ->assertJsonCount(3, 'data.items')
            ->assertJsonPath('data.pagination.total', 3);
    }

    public function test_user_can_only_view_assigned_tasks(): void
    {
        $user = $this->regularUser();

        Task::factory()->count(2)->create([
            'assigned_to' => $user->id,
        ]);

        Task::factory()->count(3)->create();

        $this->actingAs($user, 'web')
            ->getJson('/api/v1/tasks')
            ->assertOk()
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.pagination.total', 2);
    }

    public function test_project_tasks_are_scoped_to_user(): void
    {
        $user = $this->regularUser();
        $project = Project::factory()->create();

        $task = Task::factory()->create([
            'project_id' => $project->id,
            'assigned_to' => $user->id,
        ]);

        Task::factory()->count(2)->create([
            'project_id' => $project->id,
        ]);

        $this->actingAs($user, 'web')
            ->getJson(
                '/api/v1/projects/'.$project->id.'/tasks'
            )
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $task->id);
    }

    public function test_user_cannot_view_another_users_task(): void
    {
        $task = Task::factory()->create();

        $this->actingAs($this->regularUser(), 'web')
            ->getJson('/api/v1/tasks/'.$task->id)
            ->assertNotFound();
    }

    public function test_admin_can_update_active_task(): void
    {
        $task = Task::factory()->create();
        $newAssignee = $this->regularUser();

        $this->actingAs($this->admin(), 'web')
            ->patchJson('/api/v1/tasks/'.$task->id, [
                'title' => 'Updated Task',
                'priority' => 'LOW',
                'assigned_to' => $newAssignee->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Task')
            ->assertJsonPath('data.priority', 'LOW')
            ->assertJsonPath(
                'data.assigned_to',
                $newAssignee->id
            );
    }

    public function test_user_cannot_edit_task_details(): void
    {
        $user = $this->regularUser();

        $task = Task::factory()->create([
            'assigned_to' => $user->id,
        ]);

        $this->actingAs($user, 'web')
            ->patchJson('/api/v1/tasks/'.$task->id, [
                'title' => 'Unauthorized Update',
            ])
            ->assertForbidden();
    }

    public function test_generic_update_cannot_change_status(): void
    {
        $task = Task::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->patchJson('/api/v1/tasks/'.$task->id, [
                'status' => 'DONE',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_user_can_start_assigned_task(): void
    {
        $user = $this->regularUser();

        $task = Task::factory()->create([
            'assigned_to' => $user->id,
        ]);

        $this->actingAs($user, 'web')
            ->patchJson(
                '/api/v1/tasks/'.$task->id.'/status',
                ['status' => 'IN_PROGRESS']
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'IN_PROGRESS');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'IN_PROGRESS',
        ]);
    }

    public function test_user_can_complete_assigned_task(): void
    {
        $user = $this->regularUser();

        $task = Task::factory()->create([
            'assigned_to' => $user->id,
            'status' => TaskStatus::IN_PROGRESS,
        ]);

        $this->actingAs($user, 'web')
            ->patchJson(
                '/api/v1/tasks/'.$task->id.'/status',
                ['status' => 'DONE']
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'DONE');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'DONE',
        ]);
    }

    public function test_user_cannot_update_another_users_status(): void
    {
        $task = Task::factory()->create();

        $this->actingAs($this->regularUser(), 'web')
            ->patchJson(
                '/api/v1/tasks/'.$task->id.'/status',
                ['status' => 'DONE']
            )
            ->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'PENDING',
        ]);
    }

    public function test_overdue_task_cannot_return_to_in_progress(): void
    {
        $user = $this->regularUser();

        $task = Task::factory()->overdue()->create([
            'assigned_to' => $user->id,
        ]);

        $this->actingAs($user, 'web')
            ->patchJson(
                '/api/v1/tasks/'.$task->id.'/status',
                ['status' => 'IN_PROGRESS']
            )
            ->assertStatus(409);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'OVERDUE',
        ]);
    }

    public function test_past_due_task_cannot_be_completed_before_scheduler_runs(): void
    {
        $user = $this->regularUser();

        $task = Task::factory()->pastDue()->create([
            'assigned_to' => $user->id,
        ]);

        $this->actingAs($user, 'web')
            ->patchJson(
                '/api/v1/tasks/'.$task->id.'/status',
                ['status' => 'DONE']
            )
            ->assertStatus(409);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'PENDING',
        ]);
    }

    public function test_admin_cannot_extend_past_due_task_deadline(): void
    {
        $task = Task::factory()->pastDue()->create();

        $this->actingAs($this->admin(), 'web')
            ->patchJson('/api/v1/tasks/'.$task->id, [
                'due_date' => now()
                    ->addDays(10)
                    ->utc()
                    ->format('Y-m-d\TH:i:s\Z'),
            ])
            ->assertStatus(409);
    }

    public function test_regular_user_cannot_close_overdue_task(): void
    {
        $user = $this->regularUser();

        $task = Task::factory()->overdue()->create([
            'assigned_to' => $user->id,
        ]);

        $this->actingAs($user, 'web')
            ->patchJson('/api/v1/tasks/'.$task->id.'/close')
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'OVERDUE',
        ]);
    }

    public function test_admin_can_close_overdue_task(): void
    {
        $task = Task::factory()->overdue()->create();

        $this->actingAs($this->admin(), 'web')
            ->patchJson('/api/v1/tasks/'.$task->id.'/close')
            ->assertOk()
            ->assertJsonPath('data.status', 'CLOSED');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'CLOSED',
        ]);
    }

    public function test_admin_cannot_close_pending_task(): void
    {
        $task = Task::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->patchJson('/api/v1/tasks/'.$task->id.'/close')
            ->assertStatus(409);
    }

    public function test_completed_task_cannot_be_reopened(): void
    {
        $task = Task::factory()->completed()->create();

        $this->actingAs($this->admin(), 'web')
            ->patchJson(
                '/api/v1/tasks/'.$task->id.'/status',
                ['status' => 'IN_PROGRESS']
            )
            ->assertStatus(409);
    }

    public function test_closed_task_cannot_be_reopened(): void
    {
        $task = Task::factory()->create([
            'status' => TaskStatus::CLOSED,
            'due_date' => now()->subDay(),
        ]);

        $this->actingAs($this->admin(), 'web')
            ->patchJson(
                '/api/v1/tasks/'.$task->id.'/status',
                ['status' => 'IN_PROGRESS']
            )
            ->assertStatus(409);
    }

    public function test_tasks_support_filtering_and_pagination(): void
    {
        Task::factory()->count(2)->create([
            'title' => 'Homepage Design',
            'priority' => 'HIGH',
        ]);

        Task::factory()->create([
            'title' => 'Database Development',
            'priority' => 'LOW',
        ]);

        $this->actingAs($this->admin(), 'web')
            ->getJson(
                '/api/v1/tasks?search=Homepage&priority=HIGH&status=PENDING&per_page=1'
            )
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.pagination.last_page', 2);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $task = Task::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->patchJson(
                '/api/v1/tasks/'.$task->id.'/status',
                ['status' => 'OVERDUE']
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_invalid_priority_filter_is_rejected(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->getJson('/api/v1/tasks?priority=INVALID')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['priority']);
    }
}