<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskFlash;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

test('converting a task flash creates a task with the same data and permanently deletes the flash', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['name' => 'Website']);
    $completedAt = now()->subDay()->startOfSecond();

    $taskFlash = TaskFlash::factory()->for($user)->create([
        'title' => 'Convert me',
        'description' => 'Keep all the data',
        'status' => TaskStatus::Completed,
        'is_important' => true,
        'is_urgent' => true,
        'due_date' => '2026-12-31',
        'completed_at' => $completedAt,
    ]);

    $this->actingAs($user)
        ->post(route('task-flashes.convert', $taskFlash), [
            'project_id' => $project->id,
        ])
        ->assertSessionHasNoErrors();

    $task = Task::query()->where('title', 'Convert me')->firstOrFail();

    expect($task->user_id)->toBe($user->id)
        ->and($task->project_id)->toBe($project->id)
        ->and($task->description)->toBe('Keep all the data')
        ->and($task->status)->toBe(TaskStatus::Completed)
        ->and($task->is_important)->toBeTrue()
        ->and($task->is_urgent)->toBeTrue()
        ->and($task->due_date?->toDateString())->toBe('2026-12-31')
        ->and($task->completed_at?->toDateTimeString())->toBe($completedAt->toDateTimeString())
        ->and(TaskFlash::withTrashed()->find($taskFlash->id))->toBeNull()
        ->and(Task::query()->count())->toBe(1);

    $this->actingAs($user)
        ->get(route('tasks.edit', $task))
        ->assertOk();
});

test('converting a task flash redirects to the created task edit page', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $taskFlash = TaskFlash::factory()->for($user)->create(['title' => 'Redirect me']);

    $response = $this->actingAs($user)
        ->post(route('task-flashes.convert', $taskFlash), [
            'project_id' => $project->id,
        ]);

    $task = Task::query()->where('title', 'Redirect me')->firstOrFail();

    $response->assertRedirect(route('tasks.edit', $task));
});

test('task flash conversion requires an active project owned by the authenticated user', function () {
    $user = User::factory()->create();
    $otherProject = Project::factory()->for(User::factory()->create())->create();
    $trashedProject = Project::factory()->for($user)->create();
    $trashedProject->delete();
    $taskFlash = TaskFlash::factory()->for($user)->create(['title' => 'Stay a flash']);

    $this->actingAs($user)
        ->post(route('task-flashes.convert', $taskFlash), [])
        ->assertSessionHasErrors('project_id');

    $this->actingAs($user)
        ->post(route('task-flashes.convert', $taskFlash), [
            'project_id' => $otherProject->id,
        ])
        ->assertSessionHasErrors('project_id');

    $this->actingAs($user)
        ->post(route('task-flashes.convert', $taskFlash), [
            'project_id' => $trashedProject->id,
        ])
        ->assertSessionHasErrors('project_id');

    expect(Task::query()->count())->toBe(0)
        ->and(TaskFlash::find($taskFlash->id))->not->toBeNull();
});

test('other users cannot convert a task flash', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($owner)->create();
    $otherProject = Project::factory()->for($other)->create();

    $this->actingAs($other)
        ->post(route('task-flashes.convert', $taskFlash), [
            'project_id' => $otherProject->id,
        ])
        ->assertForbidden();

    expect(Task::query()->count())->toBe(0)
        ->and(TaskFlash::find($taskFlash->id))->not->toBeNull();
});

test('a trashed task flash cannot be converted', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $taskFlash = TaskFlash::factory()->for($user)->create();
    $taskFlash->delete();

    $this->actingAs($user)
        ->post(route('task-flashes.convert', $taskFlash), [
            'project_id' => $project->id,
        ])
        ->assertNotFound();

    expect(Task::query()->count())->toBe(0)
        ->and(TaskFlash::withTrashed()->findOrFail($taskFlash->id)->trashed())->toBeTrue();
});
