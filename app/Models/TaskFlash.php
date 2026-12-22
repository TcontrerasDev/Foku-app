<?php

namespace App\Models;

use App\Enums\TaskStatus;
use App\Policies\TaskFlashPolicy;
use Database\Factories\TaskFlashFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string|null $description
 * @property TaskStatus $status
 * @property bool $is_important
 * @property bool $is_urgent
 * @property Carbon|null $due_date
 * @property Carbon|null $completed_at
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[UsePolicy(TaskFlashPolicy::class)]
#[Table('foku_task_flashes')]
#[Fillable([
    'title',
    'description',
    'status',
    'is_important',
    'is_urgent',
    'due_date',
    'completed_at',
])]
class TaskFlash extends Model
{
    /** @use HasFactory<TaskFlashFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'is_important' => 'boolean',
            'is_urgent' => 'boolean',
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns the task flash.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
