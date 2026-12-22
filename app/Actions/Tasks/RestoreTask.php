<?php

namespace App\Actions\Tasks;

use App\Models\Note;
use App\Models\Task;
use Illuminate\Support\Facades\DB;

class RestoreTask
{
    public function handle(Task $task): void
    {
        DB::transaction(function () use ($task): void {
            Note::withTrashed()
                ->where('noteable_type', Task::class)
                ->where('noteable_id', $task->id)
                ->where('deleted_with_parent', true)
                ->whereNotNull('deleted_at')
                ->update([
                    'deleted_at' => null,
                    'deleted_with_parent' => false,
                ]);

            $task->restore();
        });
    }
}
