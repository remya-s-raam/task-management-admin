<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isUser();
    }

    public function view(
        User $user,
        Task $task
    ): Response {
        return $user->isAdmin()
            || (
                $user->isUser()
                && $task->assigned_to === $user->id
            )
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(
        User $user,
        Task $task
    ): bool {
        return $user->isAdmin();
    }

    public function updateStatus(
        User $user,
        Task $task
    ): Response {
        return $this->view($user, $task);
    }

    public function close(
        User $user,
        Task $task
    ): bool {
        return $user->isAdmin();
    }
}