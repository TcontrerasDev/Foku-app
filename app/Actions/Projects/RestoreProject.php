<?php

namespace App\Actions\Projects;

use App\Models\Note;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class RestoreProject
{
    public function handle(Project $project): void
    {
        DB::transaction(function () use ($project): void {
            $restoredTaskIds = $project->tasks()
                ->withTrashed()
                ->where('deleted_with_project', true)
                ->pluck('id');

            $project->tasks()
                ->withTrashed()
                ->where('deleted_with_project', true)
                ->update([
                    'deleted_at' => null,
                    'deleted_with_project' => false,
                ]);

            Note::withTrashed()
                ->where('deleted_with_parent', true)
                ->whereNotNull('deleted_at')
                ->where(function (Builder $query) use ($project, $restoredTaskIds): void {
                    $query->where(function (Builder $query) use ($project): void {
                        $query->where('noteable_type', Project::class)
                            ->where('noteable_id', $project->id);
                    });

                    if ($restoredTaskIds->isNotEmpty()) {
                        $query->orWhere(function (Builder $query) use ($restoredTaskIds): void {
                            $query->where('noteable_type', Task::class)
                                ->whereIn('noteable_id', $restoredTaskIds);
                        });
                    }
                })
                ->update([
                    'deleted_at' => null,
                    'deleted_with_parent' => false,
                ]);

            $project->restore();
        });
    }
}
