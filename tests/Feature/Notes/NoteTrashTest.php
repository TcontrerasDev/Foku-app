<?php

use App\Models\Note;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('deleting a note moves it to the trash and hides it from the index', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create(['title' => 'Trash me']);

    $this->actingAs($user)
        ->delete(route('notes.destroy', $note))
        ->assertRedirect(route('notes.index'));

    expect(Note::find($note->id))->toBeNull()
        ->and(Note::withTrashed()->findOrFail($note->id)->trashed())->toBeTrue();

    $this->actingAs($user)
        ->get(route('notes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notes/index', false)
            ->has('notes', 0)
        );
});

test('notes trash page lists only the user individually trashed notes with an active parent or independent', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['name' => 'Website']);
    $task = Task::factory()->for($user)->for($project)->create(['title' => 'Write docs']);

    $independentNote = Note::factory()->for($user)->create(['title' => 'Independent']);
    $projectNote = Note::factory()->for($user)->for($project, 'noteable')->create(['title' => 'Project note']);
    $taskNote = Note::factory()->for($user)->for($task, 'noteable')->create(['title' => 'Task note']);

    $independentNote->delete();
    $projectNote->delete();
    $taskNote->delete();

    $otherNote = Note::factory()->for(User::factory()->create())->create();
    $otherNote->delete();

    $cascadeProject = Project::factory()->for($user)->create();
    Note::factory()->for($user)->for($cascadeProject, 'noteable')->create();
    $this->actingAs($user)->delete(route('projects.destroy', $cascadeProject));

    $parentTask = Task::factory()->for($user)->for($project)->create();
    $noteWithTrashedParent = Note::factory()->for($user)->for($parentTask, 'noteable')->create();
    $noteWithTrashedParent->delete();
    $this->actingAs($user)->delete(route('tasks.destroy', $parentTask));

    $this->actingAs($user)
        ->get(route('notes.trash'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notes/trash', false)
            ->has('notes', 3)
            ->where('notes.0.id', $taskNote->id)
            ->where('notes.0.title', 'Task note')
            ->where('notes.0.noteable_type', 'task')
            ->where('notes.0.noteable_id', $task->id)
            ->where('notes.0.noteable.id', $task->id)
            ->where('notes.0.noteable.type', 'task')
            ->where('notes.0.noteable.label', 'Write docs')
            ->where('notes.0.deleted_at', $taskNote->deleted_at?->toIso8601String())
            ->where('notes.1.id', $projectNote->id)
            ->where('notes.1.title', 'Project note')
            ->where('notes.1.noteable_type', 'project')
            ->where('notes.1.noteable_id', $project->id)
            ->where('notes.1.noteable.label', 'Website')
            ->where('notes.2.id', $independentNote->id)
            ->where('notes.2.title', 'Independent')
            ->where('notes.2.noteable_type', null)
            ->where('notes.2.noteable_id', null)
            ->where('notes.2.noteable', null)
        );
});

test('restoring a trashed note brings it back to the active list', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $note = Note::factory()->for($user)->for($project, 'noteable')->create(['title' => 'Restore me']);
    $note->delete();

    $this->actingAs($user)
        ->patch(route('notes.restore', $note))
        ->assertRedirect(route('notes.trash'));

    $freshNote = Note::withTrashed()->findOrFail($note->id);

    expect($freshNote->trashed())->toBeFalse()
        ->and($freshNote->deleted_with_parent)->toBeFalse()
        ->and($freshNote->noteable_type)->toBe(Project::class)
        ->and($freshNote->noteable_id)->toBe($project->id);
});

test('force deleting a note removes it permanently', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    $note->delete();

    $this->actingAs($user)
        ->delete(route('notes.force-destroy', $note))
        ->assertRedirect(route('notes.trash'));

    expect(Note::withTrashed()->find($note->id))->toBeNull();
});

test('other users cannot restore or permanently delete a trashed note', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $note = Note::factory()->for($owner)->create();
    $note->delete();

    $this->actingAs($other)
        ->patch(route('notes.restore', $note))
        ->assertForbidden();

    $this->actingAs($other)
        ->delete(route('notes.force-destroy', $note))
        ->assertForbidden();

    expect(Note::withTrashed()->findOrFail($note->id)->trashed())->toBeTrue();
});

test('notes deleted with their parent cannot be restored or permanently deleted individually', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create();
    $projectNote = Note::factory()->for($user)->for($project, 'noteable')->create();
    $taskNote = Note::factory()->for($user)->for($task, 'noteable')->create();

    $this->actingAs($user)
        ->delete(route('projects.destroy', $project))
        ->assertRedirect(route('projects.index'));

    foreach ([$projectNote, $taskNote] as $note) {
        $this->actingAs($user)
            ->patch(route('notes.restore', $note))
            ->assertRedirect(route('notes.trash'));

        $this->actingAs($user)
            ->delete(route('notes.force-destroy', $note))
            ->assertRedirect(route('notes.trash'));

        $freshNote = Note::withTrashed()->findOrFail($note->id);

        expect($freshNote->trashed())->toBeTrue()
            ->and($freshNote->deleted_with_parent)->toBeTrue();
    }
});

test('a note cannot be restored or permanently deleted while its parent is in the trash', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create();
    $note = Note::factory()->for($user)->for($task, 'noteable')->create();

    $this->actingAs($user)
        ->delete(route('notes.destroy', $note))
        ->assertRedirect(route('notes.index'));

    $this->actingAs($user)
        ->delete(route('tasks.destroy', $task))
        ->assertRedirect(route('tasks.index'));

    $this->actingAs($user)
        ->get(route('notes.trash'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notes/trash', false)
            ->has('notes', 0)
        );

    $this->actingAs($user)
        ->patch(route('notes.restore', $note))
        ->assertRedirect(route('notes.trash'));

    $this->actingAs($user)
        ->delete(route('notes.force-destroy', $note))
        ->assertRedirect(route('notes.trash'));

    $freshNote = Note::withTrashed()->findOrFail($note->id);

    expect($freshNote->trashed())->toBeTrue()
        ->and($freshNote->deleted_with_parent)->toBeFalse();

    $this->actingAs($user)
        ->patch(route('tasks.restore', $task))
        ->assertRedirect(route('tasks.trash'));

    $this->actingAs($user)
        ->patch(route('notes.restore', $note))
        ->assertRedirect(route('notes.trash'));

    expect(Note::find($note->id))->not->toBeNull();
});
