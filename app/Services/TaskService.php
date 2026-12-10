<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TaskService
{
    private const RELATIONS = [
        'project:id,name',
        'assignee:id,name',
        'creator:id,name',
    ];

    private function visibleTasks(
        User $user
    ): Builder {
        $query = Task::query()
            ->with(self::RELATIONS);

        if (! $user->isAdmin()) {
            $query->where(
                'assigned_to',
                $user->id
            );
        }

        return $query;
    }

    public function list(
        User $user,
        array $filters,
        ?Project $project = null
    ): LengthAwarePaginator {
        $query = $this->visibleTasks($user);

        if ($project !== null) {
            $query->where(
                'project_id',
                $project->id
            );
        }

        $search = trim(
            $filters['search'] ?? ''
        );

        if ($search !== '') {
            $query->where(
                function (Builder $query) use ($search) {
                    $query
                        ->where(
                            'title',
                            'like',
                            '%'.$search.'%'
                        )
                        ->orWhere(
                            'description',
                            'like',
                            '%'.$search.'%'
                        );
                }
            );
        }

        if (isset($filters['status'])) {
            $query->where(
                'status',
                $filters['status']
            );
        }

        if (isset($filters['priority'])) {
            $query->where(
                'priority',
                $filters['priority']
            );
        }

        return $query
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->paginate(
                (int) ($filters['per_page'] ?? 15)
            )
            ->withQueryString();
    }

    public function find(
        User $user,
        int $taskId
    ): Task {
        return $this->visibleTasks($user)
            ->findOrFail($taskId);
    }

    public function create(
        User $user,
        Project $project,
        array $data
    ): Task {
        return DB::transaction(
            function () use ($user, $project, $data): Task {

                Gate::forUser($user)->authorize(
                    'create',
                    Task::class
                );

                $lockedProject = Project::query()
                    ->lockForUpdate()
                    ->findOrFail($project->id);

                $assignee = $this->findAssignee(
                    (int) $data['assigned_to']
                );

                $attributes = Arr::only($data, [
                    'title',
                    'description',
                    'priority',
                    'due_date',
                ]);

                $attributes['due_date'] =
                    $this->parseDeadline(
                        $data['due_date']
                    );

                $task = new Task($attributes);

                $task->status = TaskStatus::PENDING;

                $task->project()->associate(
                    $lockedProject
                );

                $task->assignee()->associate(
                    $assignee
                );

                $task->creator()->associate($user);

                $task->save();

                return $task->load(self::RELATIONS);
            },
            3
        );
    }

    public function update(
        User $user,
        Task $task,
        array $data
    ): Task {
        return DB::transaction(
            function () use ($user, $task, $data): Task {

                $lockedTask = $this->lockTask(
                    $task->id
                );

                Gate::forUser($user)->authorize(
                    'update',
                    $lockedTask
                );

                $this->ensureActive($lockedTask);

                $attributes = Arr::only($data, [
                    'title',
                    'description',
                    'priority',
                    'due_date',
                ]);

                if (isset($attributes['due_date'])) {
                    $attributes['due_date'] =
                        $this->parseDeadline(
                            $attributes['due_date']
                        );
                }

                $lockedTask->fill($attributes);

                if (isset($data['assigned_to'])) {
                    $assignee = $this->findAssignee(
                        (int) $data['assigned_to']
                    );

                    $lockedTask->assignee()
                        ->associate($assignee);
                }

                $lockedTask->save();

                return $lockedTask
                    ->load(self::RELATIONS);
            },
            3
        );
    }

    public function updateStatus(
        User $user,
        Task $task,
        TaskStatus $status
    ): Task {
        return DB::transaction(
            function () use ($user, $task, $status): Task {

                $lockedTask = $this->lockTask(
                    $task->id
                );

                Gate::forUser($user)->authorize(
                    'updateStatus',
                    $lockedTask
                );

                $this->ensureActive($lockedTask);

                if (! in_array($status, [
                    TaskStatus::IN_PROGRESS,
                    TaskStatus::DONE,
                ], true)) {
                    abort(
                        409,
                        'The requested status is not allowed.'
                    );
                }

                if (! $lockedTask->status
                    ->canTransitionTo($status)) {
                    abort(
                        409,
                        'Invalid task status transition.'
                    );
                }

                $lockedTask->status = $status;

                $lockedTask->save();

                return $lockedTask
                    ->load(self::RELATIONS);
            },
            3
        );
    }

    public function close(
        User $user,
        Task $task
    ): Task {
        return DB::transaction(
            function () use ($user, $task): Task {

                $lockedTask = $this->lockTask(
                    $task->id
                );

                Gate::forUser($user)->authorize(
                    'close',
                    $lockedTask
                );

                if (
                    $lockedTask->status
                    !== TaskStatus::OVERDUE
                ) {
                    abort(
                        409,
                        'Only overdue tasks can be closed.'
                    );
                }

                $lockedTask->status =
                    TaskStatus::CLOSED;

                $lockedTask->save();

                return $lockedTask
                    ->load(self::RELATIONS);
            },
            3
        );
    }

    private function lockTask(int $taskId): Task
    {
        return Task::query()
            ->lockForUpdate()
            ->findOrFail($taskId);
    }

    private function ensureActive(Task $task): void
    {
        if (! $task->status->canBecomeOverdue()) {
            abort(
                409,
                'Only active tasks can be modified.'
            );
        }

        if ($task->due_date->lessThan(now())) {
            abort(
                409,
                'The task deadline has passed.'
            );
        }
    }

    private function findAssignee(int $userId): User
    {
        $user = User::query()
            ->whereKey($userId)
            ->where('role', UserRole::USER->value)
            ->lockForUpdate()
            ->first();

        if ($user === null) {
            throw ValidationException::withMessages([
                'assigned_to' => [
                    'The selected user is not available.',
                ],
            ]);
        }

        return $user;
    }

    private function parseDeadline(
        string $deadline
    ): CarbonImmutable {
        $date = CarbonImmutable::parse(
            $deadline
        )->utc();

        if ($date->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages([
                'due_date' => [
                    'The task deadline must be in the future.',
                ],
            ]);
        }

        return $date;
    }
}