<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

/**
 * Authorization rules for tasks.
 *
 * Each method returns true only when the logged-in user owns the task.
 * Controllers call $this->authorize('view', $task) to enforce these rules.
 */
class TaskPolicy
{
    /**
     * Whether the user may view a task.
     */
    public function view(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }

    /**
     * Whether the user may update a task.
     */
    public function update(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }

    /**
     * Whether the user may delete a task.
     */
    public function delete(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }
}

