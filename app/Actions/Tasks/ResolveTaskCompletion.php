<?php

namespace App\Actions\Tasks;

use App\Enums\TaskStatus;
use App\Models\Task;

class ResolveTaskCompletion
{
    /**
     * Keep completed_at consistent with the task status.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function handle(array $attributes, ?Task $task = null): array
    {
        $status = $attributes['status'] ?? ($task !== null ? $task->status : TaskStatus::Pending);

        if (is_string($status)) {
            $status = TaskStatus::from($status);
        }

        if ($status === TaskStatus::Completed) {
            $completedAt = $attributes['completed_at'] ?? ($task !== null ? $task->completed_at : null);

            $attributes['completed_at'] = $completedAt ?? now();
        } else {
            $attributes['completed_at'] = null;
        }

        return $attributes;
    }
}
