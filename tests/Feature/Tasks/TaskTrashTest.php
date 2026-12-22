<?php

use App\Enums\TaskStatus;
use App\Models\Note;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('deleting a task moves it and its active notes to the trash', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create();
    $activeNote = Note::factory()->for($user)->for($task, 'noteable')->create();
    $individuallyTrashedNote = Note::factory()->for($user)->for($task, 'noteable')->create();
    $individuallyTrashedNote->delete();

    $otherTask = Task::factory()->for($user)->for($project)->create();
    $otherNote = Note::factory()->for($user)->for($otherTask, 'noteable')->create();

    $this->actingAs($user)
        ->delete(route('tasks.destroy', $task))
        ->assertRedirect(route('tasks.index'));

    $freshTask = Task::withTrashed()->findOrFail($task->id);
    $freshActiveNote = Note::withTrashed()->findOrFail($activeNote->id);
    $freshTrashedNote = Note::withTrashed()->findOrFail($individuallyTrashedNote->id);

    expect($freshTask->trashed())->toBeTrue()
        ->and($freshActiveNote->trashed())->toBeTrue()
        ->and($freshActiveNote->deleted_with_parent)->toBeTrue()
        ->and($freshTrashedNote->trashed())->toBeTrue()
        ->and($freshTrashedNote->deleted_with_parent)->toBeFalse()
        ->and(Note::withTrashed()->findOrFail($otherNote->id)->trashed())->toBeFalse();
});

test('tasks trash page only lists the authenticated user individually trashed tasks', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['name' => 'Work']);
    $task = Task::factory()->for($user)->for($project)->create([
        'title' => 'Buy milk',
        'status' => TaskStatus::Pending,
    ]);
    $task->delete();

    $otherUser = User::factory()->create();
    $otherProject = Project::factory()->for($otherUser)->create();
    $otherTask = Task::factory()->for($otherUser)->for($otherProject)->create();
    $otherTask->delete();

    $cascadeProject = Project::factory()->for($user)->create(['name' => 'Cascade']);
    Task::factory()->for($user)->for($cascadeProject)->create(['title' => 'Cascade task']);
    $this->actingAs($user)->delete(route('projects.destroy', $cascadeProject));

    $this->actingAs($user)
        ->get(route('tasks.trash'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/trash', false)
            ->has('tasks', 1)
            ->where('tasks.0.id', $task->id)
            ->where('tasks.0.title', 'Buy milk')
            ->where('tasks.0.status', 'pending')
            ->where('tasks.0.project.id', $project->id)
            ->where('tasks.0.project.name', 'Work')
            ->where('tasks.0.deleted_at', $task->deleted_at?->toIso8601String())
        );
});

test('restoring a task restores only the notes deleted with it', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create();
    $taskNote = Note::factory()->for($user)->for($task, 'noteable')->create();
    $individuallyTrashedNote = Note::factory()->for($user)->for($task, 'noteable')->create();
    $individuallyTrashedNote->delete();

    $otherTask = Task::factory()->for($user)->for($project)->create();
    $otherNote = Note::factory()->for($user)->for($otherTask, 'noteable')->create();

    $this->actingAs($user)->delete(route('tasks.destroy', $task));

    $this->actingAs($user)
        ->patch(route('tasks.restore', $task))
        ->assertRedirect(route('tasks.trash'));

    $freshTask = Task::withTrashed()->findOrFail($task->id);
    $freshTaskNote = Note::withTrashed()->findOrFail($taskNote->id);
    $freshTrashedNote = Note::withTrashed()->findOrFail($individuallyTrashedNote->id);

    expect($freshTask->trashed())->toBeFalse()
        ->and($freshTaskNote->trashed())->toBeFalse()
        ->and($freshTaskNote->deleted_with_parent)->toBeFalse()
        ->and($freshTrashedNote->trashed())->toBeTrue()
        ->and($freshTrashedNote->deleted_with_parent)->toBeFalse()
        ->and(Note::withTrashed()->findOrFail($otherNote->id)->trashed())->toBeFalse();
});

test('force deleting a task removes the task and all its notes permanently', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create();
    $activeNote = Note::factory()->for($user)->for($task, 'noteable')->create();
    $individuallyTrashedNote = Note::factory()->for($user)->for($task, 'noteable')->create();
    $individuallyTrashedNote->delete();

    $otherTask = Task::factory()->for($user)->for($project)->create();
    $otherNote = Note::factory()->for($user)->for($otherTask, 'noteable')->create();

    $this->actingAs($user)->delete(route('tasks.destroy', $task));

    $this->actingAs($user)
        ->delete(route('tasks.force-destroy', $task))
        ->assertRedirect(route('tasks.trash'));

    expect(Task::withTrashed()->find($task->id))->toBeNull()
        ->and(Note::withTrashed()->find($activeNote->id))->toBeNull()
        ->and(Note::withTrashed()->find($individuallyTrashedNote->id))->toBeNull()
        ->and(Note::withTrashed()->find($otherNote->id))->not->toBeNull();
});

test('other users cannot restore or permanently delete a trashed task', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $project = Project::factory()->for($owner)->create();
    $task = Task::factory()->for($owner)->for($project)->create();
    $task->delete();

    $this->actingAs($other)
        ->patch(route('tasks.restore', $task))
        ->assertForbidden();

    $this->actingAs($other)
        ->delete(route('tasks.force-destroy', $task))
        ->assertForbidden();

    expect(Task::withTrashed()->findOrFail($task->id)->trashed())->toBeTrue();
});

test('tasks deleted with their project cannot be restored or deleted individually', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create();

    $this->actingAs($user)
        ->delete(route('projects.destroy', $project))
        ->assertRedirect(route('projects.index'));

    $this->actingAs($user)
        ->get(route('tasks.trash'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/trash', false)
            ->has('tasks', 0)
        );

    $this->actingAs($user)
        ->patch(route('tasks.restore', $task))
        ->assertRedirect(route('tasks.trash'));

    $this->actingAs($user)
        ->delete(route('tasks.force-destroy', $task))
        ->assertRedirect(route('tasks.trash'));

    $freshTask = Task::withTrashed()->findOrFail($task->id);

    expect($freshTask->trashed())->toBeTrue()
        ->and($freshTask->deleted_with_project)->toBeTrue();
});
