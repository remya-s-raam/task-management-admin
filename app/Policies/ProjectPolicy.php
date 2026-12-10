<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isUser();
    }

    public function view(
        User $user,
        Project $project
    ): Response {
        if ($user->isAdmin()) {
            return Response::allow();
        }

        $hasAssignedTasks = $project->tasks()
            ->where('assigned_to', $user->id)
            ->exists();

        return $hasAssignedTasks
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(
        User $user,
        Project $project
    ): bool {
        return $user->isAdmin();
    }

    public function delete(
        User $user,
        Project $project
    ): bool {
        return $user->isAdmin();
    }
}