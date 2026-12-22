<?php

namespace App\Policies;

use App\Models\TaskFlash;
use App\Models\User;

class TaskFlashPolicy
{
    /**
     * Determine whether the user can view any task flashes.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the task flash.
     */
    public function view(User $user, TaskFlash $taskFlash): bool
    {
        return $taskFlash->user_id === $user->id;
    }

    /**
     * Determine whether the user can create task flashes.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the task flash.
     */
    public function update(User $user, TaskFlash $taskFlash): bool
    {
        return $taskFlash->user_id === $user->id;
    }

    /**
     * Determine whether the user can convert the task flash into a task.
     */
    public function convert(User $user, TaskFlash $taskFlash): bool
    {
        return $taskFlash->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the task flash.
     */
    public function delete(User $user, TaskFlash $taskFlash): bool
    {
        return $taskFlash->user_id === $user->id;
    }

    /**
     * Determine whether the user can restore the task flash.
     */
    public function restore(User $user, TaskFlash $taskFlash): bool
    {
        return $taskFlash->user_id === $user->id;
    }

    /**
     * Determine whether the user can permanently delete the task flash.
     */
    public function forceDelete(User $user, TaskFlash $taskFlash): bool
    {
        return $taskFlash->user_id === $user->id;
    }
}
