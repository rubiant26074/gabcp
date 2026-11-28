<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('tasks.view');
    }

    public function view(User $user, Task $task): bool
    {
        return $user->hasPermission('tasks.view')
            || ($user->hasPermission('my_tasks.access') && $task->manpower?->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('tasks.create');
    }

    public function update(User $user, Task $task): bool
    {
        return $user->hasPermission('tasks.execute');
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->hasPermission('tasks.delete');
    }

    public function executeAsManpower(User $user, Task $task): bool
    {
        return $user->hasPermission('my_tasks.access') && $task->manpower?->user_id === $user->id;
    }

    public function start(User $user, Task $task): bool
    {
        return $this->executeAsManpower($user, $task);
    }

    public function submitForApproval(User $user, Task $task): bool
    {
        return $this->executeAsManpower($user, $task);
    }

    public function uploadEvidence(User $user, Task $task): bool
    {
        return $this->executeAsManpower($user, $task);
    }

    public function deleteEvidence(User $user, Task $task): bool
    {
        return $this->executeAsManpower($user, $task) || $user->hasPermission('tasks.execute');
    }

    public function approve(User $user, Task $task): bool
    {
        return $user->hasPermission('approvals.decide');
    }

    public function reject(User $user, Task $task): bool
    {
        return $user->hasPermission('approvals.decide');
    }
}
