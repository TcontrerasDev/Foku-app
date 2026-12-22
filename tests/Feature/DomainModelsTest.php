<?php

use App\Enums\TaskStatus;
use App\Models\Category;
use App\Models\Note;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskFlash;
use App\Models\User;

test('factories create valid records with their relationships', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $category = Category::factory()->for($user)->create();
    $project->categories()->attach($category);

    $task = Task::factory()
        ->for($user)
        ->for($project)
        ->create([
            'due_date' => '2026-12-31',
            'is_important' => true,
        ]);
    $completedTask = Task::factory()->for($user)->for($project)->completed()->create();
    $taskFlash = TaskFlash::factory()->for($user)->create();
    $projectNote = Note::factory()->for($user)->for($project, 'noteable')->create();
    $taskNote = Note::factory()->for($user)->for($task, 'noteable')->create();
    $independentNote = Note::factory()->for($user)->create();

    expect($task->status)->toBe(TaskStatus::Pending)
        ->and($task->due_date?->toDateString())->toBe('2026-12-31')
        ->and($task->is_important)->toBeTrue()
        ->and($task->deleted_with_project)->toBeFalse()
        ->and($completedTask->status)->toBe(TaskStatus::Completed)
        ->and($completedTask->completed_at)->not->toBeNull()
        ->and($taskFlash->status)->toBe(TaskStatus::Pending)
        ->and($projectNote->deleted_with_parent)->toBeFalse()
        ->and($user->projects->contains($project))->toBeTrue()
        ->and($user->categories->contains($category))->toBeTrue()
        ->and($user->tasks->contains($task))->toBeTrue()
        ->and($user->taskFlashes->contains($taskFlash))->toBeTrue()
        ->and($user->notes->contains($independentNote))->toBeTrue()
        ->and($project->tasks->contains($task))->toBeTrue()
        ->and($project->categories->contains($category))->toBeTrue()
        ->and($project->notes->contains($projectNote))->toBeTrue()
        ->and($category->projects->contains($project))->toBeTrue()
        ->and($task->project->is($project))->toBeTrue()
        ->and($task->notes->contains($taskNote))->toBeTrue()
        ->and($projectNote->noteable->is($project))->toBeTrue()
        ->and($taskNote->noteable->is($task))->toBeTrue()
        ->and($independentNote->noteable)->toBeNull();
});

test('soft-deletable models use the trash while categories are removed permanently', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create();
    $taskFlash = TaskFlash::factory()->for($user)->create();
    $note = Note::factory()->for($user)->for($project, 'noteable')->create();
    $category = Category::factory()->for($user)->create();

    $project->delete();
    $task->delete();
    $taskFlash->delete();
    $note->delete();
    $category->delete();

    expect(Project::find($project->id))->toBeNull()
        ->and(Project::withTrashed()->find($project->id))->not->toBeNull()
        ->and(Task::find($task->id))->toBeNull()
        ->and(Task::withTrashed()->find($task->id))->not->toBeNull()
        ->and(TaskFlash::find($taskFlash->id))->toBeNull()
        ->and(TaskFlash::withTrashed()->find($taskFlash->id))->not->toBeNull()
        ->and(Note::find($note->id))->toBeNull()
        ->and(Note::withTrashed()->find($note->id))->not->toBeNull()
        ->and(Category::find($category->id))->toBeNull();
});
