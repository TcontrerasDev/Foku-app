<?php

namespace App\Actions\Tasks;

use App\Models\Note;
use App\Models\Task;
use Illuminate\Support\Facades\DB;

class ForceDeleteTask
{
    public function handle(Task $task): void
    {
        DB::transaction(function () use ($task): void {
            Note::withTrashed()
                ->where('noteable_type', Task::class)
                ->where('noteable_id', $task->id)
                ->forceDelete();

            $task->forceDelete();
        });
    }
}
