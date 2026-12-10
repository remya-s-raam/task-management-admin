<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\IndexProjectRequest;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Services\ProjectService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $projectService
    ) {}

    public function index(
        IndexProjectRequest $request
    ): JsonResponse {
        $projects = $this->projectService->list(
            $request->user(),
            $request->validated()
        );

        return ApiResponse::success(
            'Projects retrieved successfully.',
            [
                'items' => ProjectResource::collection(
                    $projects->getCollection()
                )->resolve($request),

                'pagination' => [
                    'current_page' => $projects->currentPage(),

                    'per_page' => $projects->perPage(),

                    'total' => $projects->total(),

                    'last_page' => $projects->lastPage(),
                ],
            ]
        );
    }

    public function store(
        StoreProjectRequest $request
    ): JsonResponse {
        $project = $this->projectService->create(
            $request->user(),
            $request->validated()
        );

        return ApiResponse::success(
            'Project created successfully.',
            new ProjectResource($project),
            201
        );
    }

    public function show(
        Request $request,
        Project $project
    ): JsonResponse {
        Gate::authorize('view', $project);

        $project = $this->projectService->find(
            $request->user(),
            $project->id
        );

        return ApiResponse::success(
            'Project retrieved successfully.',
            new ProjectResource($project)
        );
    }

    public function update(
        UpdateProjectRequest $request,
        Project $project
    ): JsonResponse {
        $project = $this->projectService->update(
            $project,
            $request->validated()
        );

        return ApiResponse::success(
            'Project updated successfully.',
            new ProjectResource($project)
        );
    }

    public function destroy(
        Project $project
    ): JsonResponse {
        Gate::authorize('delete', $project);

        $deleted = $this->projectService->delete(
            $project
        );

        if (! $deleted) {
            return ApiResponse::error(
                'Projects containing tasks cannot be deleted.',
                409
            );
        }

        return ApiResponse::success(
            'Project deleted successfully.'
        );
    }
}