<?php

namespace App\Actions\Projects;

use App\Models\Note;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ForceDeleteProject
{
    public function handle(Project $project): void
    {
        DB::transaction(function () use ($project): void {
            $taskIds = $project->tasks()->withTrashed()->pluck('id');

            Note::withTrashed()
                ->where(function (Builder $query) use ($project, $taskIds): void {
                    $query->where(function (Builder $query) use ($project): void {
                        $query->where('noteable_type', Project::class)
                            ->where('noteable_id', $project->id);
                    });

                    if ($taskIds->isNotEmpty()) {
                        $query->orWhere(function (Builder $query) use ($taskIds): void {
                            $query->where('noteable_type', Task::class)
                                ->whereIn('noteable_id', $taskIds);
                        });
                    }
                })
                ->forceDelete();

            Task::withTrashed()
                ->where('project_id', $project->id)
                ->forceDelete();

            $project->categories()->detach();
            $project->forceDelete();
        });
    }
}
