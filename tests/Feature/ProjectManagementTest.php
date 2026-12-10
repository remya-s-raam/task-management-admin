<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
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

    public function test_guest_cannot_view_projects(): void
    {
        $this->getJson('/api/v1/projects')
            ->assertUnauthorized();
    }

    public function test_admin_can_create_project(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->postJson('/api/v1/projects', [
                'name' => 'Website Development',
                'description' => 'A new company website.',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath(
                'data.name',
                'Website Development'
            )
            ->assertJsonPath(
                'data.creator.id',
                $admin->id
            )
            ->assertJsonPath(
                'data.tasks_count',
                0
            );

        $this->assertDatabaseHas('projects', [
            'name' => 'Website Development',
            'created_by' => $admin->id,
        ]);
    }

    public function test_regular_user_cannot_create_project(): void
    {
        $this->actingAs($this->regularUser(), 'web')
            ->postJson('/api/v1/projects', [
                'name' => 'Unauthorized Project',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('projects', [
            'name' => 'Unauthorized Project',
        ]);
    }

    public function test_project_name_is_required(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->postJson('/api/v1/projects', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_project_creator_cannot_be_spoofed(): void
    {
        $admin = $this->admin();

        $anotherUser = $this->regularUser();

        $this->actingAs($admin, 'web')
            ->postJson('/api/v1/projects', [
                'name' => 'Spoofed Project',
                'created_by' => $anotherUser->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'created_by',
            ]);

        $this->assertDatabaseMissing('projects', [
            'name' => 'Spoofed Project',
        ]);
    }

    public function test_admin_can_view_all_projects(): void
    {
        $admin = $this->admin();

        Project::factory()->count(3)->create();

        $this->actingAs($admin, 'web')
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonCount(3, 'data.items')
            ->assertJsonPath(
                'data.pagination.total',
                3
            );
    }

    public function test_user_can_only_view_assigned_projects(): void
    {
        $user = $this->regularUser();

        $otherUser = $this->regularUser();

        $assignedProject = Project::factory()->create();

        $otherProject = Project::factory()->create();

        Task::factory()->create([
            'project_id' => $assignedProject->id,
            'assigned_to' => $user->id,
        ]);

        Task::factory()->create([
            'project_id' => $otherProject->id,
            'assigned_to' => $otherUser->id,
        ]);

        Project::factory()->create();

        $this->actingAs($user, 'web')
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath(
                'data.items.0.id',
                $assignedProject->id
            )
            ->assertJsonPath(
                'data.pagination.total',
                1
            );
    }

    public function test_user_cannot_view_unassigned_project(): void
    {
        $user = $this->regularUser();

        $project = Project::factory()->create();

        Task::factory()->create([
            'project_id' => $project->id,
            'assigned_to' => $this->regularUser()->id,
        ]);

        $this->actingAs($user, 'web')
            ->getJson('/api/v1/projects/'.$project->id)
            ->assertNotFound();
    }

    public function test_user_only_sees_own_task_count(): void
    {
        $user = $this->regularUser();

        $otherUser = $this->regularUser();

        $project = Project::factory()->create();

        Task::factory()->count(2)->create([
            'project_id' => $project->id,
            'assigned_to' => $user->id,
        ]);

        Task::factory()->count(3)->create([
            'project_id' => $project->id,
            'assigned_to' => $otherUser->id,
        ]);

        $this->actingAs($user, 'web')
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonPath(
                'data.items.0.tasks_count',
                2
            );
    }

    public function test_admin_can_update_project(): void
    {
        $admin = $this->admin();

        $project = Project::factory()->create([
            'description' => 'Original description.',
        ]);

        $this->actingAs($admin, 'web')
            ->patchJson(
                '/api/v1/projects/'.$project->id,
                [
                    'name' => 'Updated Project Name',
                ]
            )
            ->assertOk()
            ->assertJsonPath(
                'data.name',
                'Updated Project Name'
            )
            ->assertJsonPath(
                'data.description',
                'Original description.'
            );

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Updated Project Name',
        ]);
    }

    public function test_regular_user_cannot_update_project(): void
    {
        $user = $this->regularUser();

        $project = Project::factory()->create();

        Task::factory()->create([
            'project_id' => $project->id,
            'assigned_to' => $user->id,
        ]);

        $this->actingAs($user, 'web')
            ->patchJson(
                '/api/v1/projects/'.$project->id,
                [
                    'name' => 'Unauthorized Update',
                ]
            )
            ->assertForbidden();

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
            'name' => 'Unauthorized Update',
        ]);
    }

    public function test_admin_can_delete_empty_project(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->admin(), 'web')
            ->deleteJson(
                '/api/v1/projects/'.$project->id
            )
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);
    }

    public function test_project_with_tasks_cannot_be_deleted(): void
    {
        $project = Project::factory()->create();

        $task = Task::factory()->create([
            'project_id' => $project->id,
        ]);

        $this->actingAs($this->admin(), 'web')
            ->deleteJson(
                '/api/v1/projects/'.$project->id
            )
            ->assertStatus(409)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
        ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
        ]);
    }

    public function test_regular_user_cannot_delete_project(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->regularUser(), 'web')
            ->deleteJson(
                '/api/v1/projects/'.$project->id
            )
            ->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
        ]);
    }

    public function test_project_search_and_pagination(): void
    {
        Project::factory()->create([
            'name' => 'Website Development',
        ]);

        Project::factory()->create([
            'name' => 'Website Maintenance',
        ]);

        Project::factory()->create([
            'name' => 'Mobile Application',
        ]);

        $this->actingAs($this->admin(), 'web')
            ->getJson(
                '/api/v1/projects?search=Website&per_page=1'
            )
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath(
                'data.pagination.total',
                2
            )
            ->assertJsonPath(
                'data.pagination.per_page',
                1
            )
            ->assertJsonPath(
                'data.pagination.last_page',
                2
            );

        $this->getJson(
            '/api/v1/projects?per_page=10000'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'per_page',
            ]);
    }
}