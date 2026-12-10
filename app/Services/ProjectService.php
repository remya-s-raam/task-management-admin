<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    private function visibleProjects(
        User $user
    ): Builder {
        $query = Project::query()
            ->with('creator:id,name');

        if ($user->isAdmin()) {
            return $query->withCount('tasks');
        }

        return $query
            ->whereHas(
                'tasks',
                function (Builder $query) use ($user) {
                    $query->where(
                        'assigned_to',
                        $user->id
                    );
                }
            )
            ->withCount([
                'tasks' => function (Builder $query) use ($user) {
                    $query->where(
                        'assigned_to',
                        $user->id
                    );
                },
            ]);
    }

    public function list(
        User $user,
        array $filters
    ): LengthAwarePaginator {
        $query = $this->visibleProjects($user);

        $search = trim(
            $filters['search'] ?? ''
        );

        if ($search !== '') {
            $query->where(
                function (Builder $query) use ($search) {
                    $query
                        ->where(
                            'name',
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

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                (int) ($filters['per_page'] ?? 15)
            )
            ->withQueryString();
    }

    public function find(
        User $user,
        int $projectId
    ): Project {
        return $this->visibleProjects($user)
            ->findOrFail($projectId);
    }

    public function create(
        User $user,
        array $data
    ): Project {
        $project = new Project($data);

        $project->creator()->associate($user);

        $project->save();

        return $project
            ->load('creator:id,name')
            ->loadCount('tasks');
    }

    public function update(
        Project $project,
        array $data
    ): Project {
        $project->update($data);

        return $project
            ->refresh()
            ->load('creator:id,name')
            ->loadCount('tasks');
    }

    public function delete(
        Project $project
    ): bool {
        return DB::transaction(
            function () use ($project): bool {
                $lockedProject = Project::query()
                    ->lockForUpdate()
                    ->findOrFail($project->id);

                if ($lockedProject->tasks()->exists()) {
                    return false;
                }

                return (bool) $lockedProject->delete();
            },
            3
        );
    }
}