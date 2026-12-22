<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;

class FilterTasks
{
    /**
     * Apply the normalized task filters to a task query.
     *
     * @param  Builder<Task>  $query
     * @param  array{
     *     search?: string|null,
     *     status?: string|null,
     *     project_id?: int|null,
     *     is_important?: bool|null,
     *     is_urgent?: bool|null,
     *     due_date_from?: string|null,
     *     due_date_to?: string|null
     * }  $filters
     * @return Builder<Task>
     */
    public function handle(Builder $query, array $filters): Builder
    {
        $search = $filters['search'] ?? null;

        if ($search !== null) {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $status = $filters['status'] ?? null;

        if ($status !== null) {
            $query->where('status', $status);
        }

        $projectId = $filters['project_id'] ?? null;

        if ($projectId !== null) {
            $query->where('project_id', $projectId);
        }

        $isImportant = $filters['is_important'] ?? null;

        if ($isImportant !== null) {
            $query->where('is_important', $isImportant);
        }

        $isUrgent = $filters['is_urgent'] ?? null;

        if ($isUrgent !== null) {
            $query->where('is_urgent', $isUrgent);
        }

        $dueDateFrom = $filters['due_date_from'] ?? null;

        if ($dueDateFrom !== null) {
            $query->whereDate('due_date', '>=', $dueDateFrom);
        }

        $dueDateTo = $filters['due_date_to'] ?? null;

        if ($dueDateTo !== null) {
            $query->whereDate('due_date', '<=', $dueDateTo);
        }

        return $query;
    }
}
