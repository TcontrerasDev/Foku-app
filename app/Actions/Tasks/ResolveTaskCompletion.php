<?php

namespace App\Actions\Tasks;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskFlash;

class ResolveTaskCompletion
{
    /**
     * Keep completed_at consistent with the task or task flash status.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function handle(array $attributes, Task|TaskFlash|null $model = null): array
    {
        $status = $attributes['status'] ?? ($model !== null ? $model->status : TaskStatus::Pending);

        if (is_string($status)) {
            $status = TaskStatus::from($status);
        }

        if ($status === TaskStatus::Completed) {
            $completedAt = $attributes['completed_at'] ?? ($model !== null ? $model->completed_at : null);

            $attributes['completed_at'] = $completedAt ?? now();
        } else {
            $attributes['completed_at'] = null;
        }

        return $attributes;
    }
}
