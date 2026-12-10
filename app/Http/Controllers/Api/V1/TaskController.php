<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\IndexTaskRequest;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Requests\Task\UpdateTaskStatusRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function __construct(
        private readonly TaskService $taskService
    ) {}

    public function index(
        IndexTaskRequest $request
    ): JsonResponse {
        return $this->paginatedResponse($request);
    }

    public function projectTasks(
        IndexTaskRequest $request,
        Project $project
    ): JsonResponse {
        Gate::authorize('view', $project);

        return $this->paginatedResponse(
            $request,
            $project
        );
    }

    public function store(
        StoreTaskRequest $request,
        Project $project
    ): JsonResponse {
        $task = $this->taskService->create(
            $request->user(),
            $project,
            $request->validated()
        );

        return ApiResponse::success(
            'Task created successfully.',
            new TaskResource($task),
            201
        );
    }

    public function show(
        Request $request,
        Task $task
    ): JsonResponse {
        Gate::authorize('view', $task);

        $task = $this->taskService->find(
            $request->user(),
            $task->id
        );

        return ApiResponse::success(
            'Task retrieved successfully.',
            new TaskResource($task)
        );
    }

    public function update(
        UpdateTaskRequest $request,
        Task $task
    ): JsonResponse {
        $task = $this->taskService->update(
            $request->user(),
            $task,
            $request->validated()
        );

        return ApiResponse::success(
            'Task updated successfully.',
            new TaskResource($task)
        );
    }

    public function updateStatus(
        UpdateTaskStatusRequest $request,
        Task $task
    ): JsonResponse {
        $status = TaskStatus::from(
            $request->validated('status')
        );

        $task = $this->taskService->updateStatus(
            $request->user(),
            $task,
            $status
        );

        return ApiResponse::success(
            'Task status updated successfully.',
            new TaskResource($task)
        );
    }

    public function close(
        Request $request,
        Task $task
    ): JsonResponse {
        Gate::authorize('close', $task);

        $task = $this->taskService->close(
            $request->user(),
            $task
        );

        return ApiResponse::success(
            'Overdue task closed successfully.',
            new TaskResource($task)
        );
    }

    private function paginatedResponse(
        IndexTaskRequest $request,
        ?Project $project = null
    ): JsonResponse {
        $tasks = $this->taskService->list(
            $request->user(),
            $request->validated(),
            $project
        );

        return ApiResponse::success(
            'Tasks retrieved successfully.',
            [
                'items' => TaskResource::collection(
                    $tasks->getCollection()
                )->resolve($request),

                'pagination' => [
                    'current_page' =>
                        $tasks->currentPage(),

                    'per_page' =>
                        $tasks->perPage(),

                    'total' =>
                        $tasks->total(),

                    'last_page' =>
                        $tasks->lastPage(),
                ],
            ]
        );
    }
}