<?php

use App\Models\Category;
use App\Models\Note;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskFlash;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('project policy allows owners and denies other users', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $project = Project::factory()->for($owner)->create();

    expect(Gate::forUser($owner)->allows('viewAny', Project::class))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('create', Project::class))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('view', $project))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('update', $project))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('delete', $project))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('restore', $project))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('forceDelete', $project))->toBeTrue()
        ->and(Gate::forUser($other)->allows('viewAny', Project::class))->toBeTrue()
        ->and(Gate::forUser($other)->allows('create', Project::class))->toBeTrue()
        ->and(Gate::forUser($other)->denies('view', $project))->toBeTrue()
        ->and(Gate::forUser($other)->denies('update', $project))->toBeTrue()
        ->and(Gate::forUser($other)->denies('delete', $project))->toBeTrue()
        ->and(Gate::forUser($other)->denies('restore', $project))->toBeTrue()
        ->and(Gate::forUser($other)->denies('forceDelete', $project))->toBeTrue();
});

test('category policy allows owners and denies other users', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $category = Category::factory()->for($owner)->create();

    expect(Gate::forUser($owner)->allows('viewAny', Category::class))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('create', Category::class))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('view', $category))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('update', $category))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('delete', $category))->toBeTrue()
        ->and(Gate::forUser($other)->allows('viewAny', Category::class))->toBeTrue()
        ->and(Gate::forUser($other)->allows('create', Category::class))->toBeTrue()
        ->and(Gate::forUser($other)->denies('view', $category))->toBeTrue()
        ->and(Gate::forUser($other)->denies('update', $category))->toBeTrue()
        ->and(Gate::forUser($other)->denies('delete', $category))->toBeTrue();
});

test('task policy allows owners and denies other users', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $project = Project::factory()->for($owner)->create();
    $task = Task::factory()->for($owner)->for($project)->create();

    expect(Gate::forUser($owner)->allows('viewAny', Task::class))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('create', Task::class))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('view', $task))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('update', $task))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('delete', $task))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('restore', $task))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('forceDelete', $task))->toBeTrue()
        ->and(Gate::forUser($other)->allows('viewAny', Task::class))->toBeTrue()
        ->and(Gate::forUser($other)->allows('create', Task::class))->toBeTrue()
        ->and(Gate::forUser($other)->denies('view', $task))->toBeTrue()
        ->and(Gate::forUser($other)->denies('update', $task))->toBeTrue()
        ->and(Gate::forUser($other)->denies('delete', $task))->toBeTrue()
        ->and(Gate::forUser($other)->denies('restore', $task))->toBeTrue()
        ->and(Gate::forUser($other)->denies('forceDelete', $task))->toBeTrue();
});

test('task flash policy allows owners to manage and convert their task flashes', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($owner)->create();

    expect(Gate::forUser($owner)->allows('viewAny', TaskFlash::class))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('create', TaskFlash::class))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('view', $taskFlash))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('update', $taskFlash))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('convert', $taskFlash))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('delete', $taskFlash))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('restore', $taskFlash))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('forceDelete', $taskFlash))->toBeTrue()
        ->and(Gate::forUser($other)->allows('viewAny', TaskFlash::class))->toBeTrue()
        ->and(Gate::forUser($other)->allows('create', TaskFlash::class))->toBeTrue()
        ->and(Gate::forUser($other)->denies('view', $taskFlash))->toBeTrue()
        ->and(Gate::forUser($other)->denies('update', $taskFlash))->toBeTrue()
        ->and(Gate::forUser($other)->denies('convert', $taskFlash))->toBeTrue()
        ->and(Gate::forUser($other)->denies('delete', $taskFlash))->toBeTrue()
        ->and(Gate::forUser($other)->denies('restore', $taskFlash))->toBeTrue()
        ->and(Gate::forUser($other)->denies('forceDelete', $taskFlash))->toBeTrue();
});

test('note policy allows owners and denies other users', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $note = Note::factory()->for($owner)->create();

    expect(Gate::forUser($owner)->allows('viewAny', Note::class))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('create', Note::class))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('view', $note))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('update', $note))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('delete', $note))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('restore', $note))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('forceDelete', $note))->toBeTrue()
        ->and(Gate::forUser($other)->allows('viewAny', Note::class))->toBeTrue()
        ->and(Gate::forUser($other)->allows('create', Note::class))->toBeTrue()
        ->and(Gate::forUser($other)->denies('view', $note))->toBeTrue()
        ->and(Gate::forUser($other)->denies('update', $note))->toBeTrue()
        ->and(Gate::forUser($other)->denies('delete', $note))->toBeTrue()
        ->and(Gate::forUser($other)->denies('restore', $note))->toBeTrue()
        ->and(Gate::forUser($other)->denies('forceDelete', $note))->toBeTrue();
});

test('policies still authorize trashed records for their owner only', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $project = Project::factory()->for($owner)->create();
    $task = Task::factory()->for($owner)->for($project)->create();

    $project->delete();
    $task->delete();

    expect(Gate::forUser($owner)->allows('restore', $project))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('forceDelete', $project))->toBeTrue()
        ->and(Gate::forUser($other)->denies('restore', $project))->toBeTrue()
        ->and(Gate::forUser($other)->denies('forceDelete', $project))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('restore', $task))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('forceDelete', $task))->toBeTrue()
        ->and(Gate::forUser($other)->denies('restore', $task))->toBeTrue()
        ->and(Gate::forUser($other)->denies('forceDelete', $task))->toBeTrue();
});
