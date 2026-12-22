<?php

namespace App\Actions\Tasks;

use App\Models\Note;
use App\Models\Task;
use Illuminate\Support\Facades\DB;

class DeleteTask
{
    public function handle(Task $task): void
    {
        DB::transaction(function () use ($task): void {
            Note::query()
                ->where('noteable_type', Task::class)
                ->where('noteable_id', $task->id)
                ->update([
                    'deleted_at' => now(),
                    'deleted_with_parent' => true,
                ]);

            $task->delete();
        });
    }
}
