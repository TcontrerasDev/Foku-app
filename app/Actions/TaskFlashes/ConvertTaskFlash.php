<?php

namespace App\Actions\TaskFlashes;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskFlash;
use Illuminate\Support\Facades\DB;

class ConvertTaskFlash
{
    public function handle(TaskFlash $taskFlash, Project $project): Task
    {
        return DB::transaction(function () use ($taskFlash, $project): Task {
            $user = $taskFlash->user()->firstOrFail();

            $task = $user->tasks()->create([
                'project_id' => $project->id,
                'title' => $taskFlash->title,
                'description' => $taskFlash->description,
                'status' => $taskFlash->status,
                'is_important' => $taskFlash->is_important,
                'is_urgent' => $taskFlash->is_urgent,
                'due_date' => $taskFlash->due_date,
                'completed_at' => $taskFlash->completed_at,
            ]);

            $taskFlash->forceDelete();

            return $task;
        });
    }
}
