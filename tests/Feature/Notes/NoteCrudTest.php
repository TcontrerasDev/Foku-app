<?php

use App\Models\Note;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected to login from note routes', function () {
    $note = Note::factory()->create();

    $this->get(route('notes.index'))->assertRedirect(route('login'));
    $this->get(route('notes.create'))->assertRedirect(route('login'));
    $this->post(route('notes.store'), ['title' => 'Note'])->assertRedirect(route('login'));
    $this->get(route('notes.edit', $note))->assertRedirect(route('login'));
    $this->patch(route('notes.update', $note), ['title' => 'Note'])->assertRedirect(route('login'));
    $this->delete(route('notes.destroy', $note))->assertRedirect(route('login'));
    $this->get(route('notes.trash'))->assertRedirect(route('login'));
    $this->patch(route('notes.restore', $note))->assertRedirect(route('login'));
    $this->delete(route('notes.force-destroy', $note))->assertRedirect(route('login'));
});

test('notes index only lists the authenticated user active notes with their optional target', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['name' => 'Website']);
    $task = Task::factory()->for($user)->for($project)->create(['title' => 'Write docs']);

    $projectNote = Note::factory()->for($user)->for($project, 'noteable')->create([
        'title' => 'Project note',
        'content' => 'Project details',
    ]);
    $taskNote = Note::factory()->for($user)->for($task, 'noteable')->create([
        'title' => 'Task note',
        'content' => 'Task details',
    ]);
    $independentNote = Note::factory()->for($user)->create([
        'title' => 'Independent note',
        'content' => 'Standalone',
    ]);

    $trashedNote = Note::factory()->for($user)->create();
    $trashedNote->delete();

    Note::factory()->for(User::factory()->create())->create();

    $this->actingAs($user)
        ->get(route('notes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notes/index', false)
            ->has('notes', 3)
            ->where('notes.0.id', $independentNote->id)
            ->where('notes.0.title', 'Independent note')
            ->where('notes.0.content', 'Standalone')
            ->where('notes.0.noteable_type', null)
            ->where('notes.0.noteable_id', null)
            ->where('notes.0.noteable', null)
            ->where('notes.1.id', $taskNote->id)
            ->where('notes.1.title', 'Task note')
            ->where('notes.1.content', 'Task details')
            ->where('notes.1.noteable_type', 'task')
            ->where('notes.1.noteable_id', $task->id)
            ->where('notes.1.noteable.id', $task->id)
            ->where('notes.1.noteable.type', 'task')
            ->where('notes.1.noteable.label', 'Write docs')
            ->where('notes.2.id', $projectNote->id)
            ->where('notes.2.title', 'Project note')
            ->where('notes.2.content', 'Project details')
            ->where('notes.2.noteable_type', 'project')
            ->where('notes.2.noteable_id', $project->id)
            ->where('notes.2.noteable.id', $project->id)
            ->where('notes.2.noteable.type', 'project')
            ->where('notes.2.noteable.label', 'Website')
        );
});

test('note create and edit pages include only the user active projects and tasks', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['name' => 'Alpha']);
    $task = Task::factory()->for($user)->for($project)->create(['title' => 'Task A']);

    $trashedProject = Project::factory()->for($user)->create(['name' => 'Trashed project']);
    $trashedProject->delete();
    $trashedTask = Task::factory()->for($user)->for($project)->create(['title' => 'Trashed task']);
    $trashedTask->delete();

    $otherUser = User::factory()->create();
    $otherProject = Project::factory()->for($otherUser)->create(['name' => 'Other project']);
    Task::factory()->for($otherUser)->for($otherProject)->create(['title' => 'Other task']);

    $note = Note::factory()->for($user)->for($task, 'noteable')->create([
        'title' => 'Plan sprint',
        'content' => 'Sprint details',
    ]);

    $this->actingAs($user)
        ->get(route('notes.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notes/create', false)
            ->has('projects', 1)
            ->where('projects.0.id', $project->id)
            ->where('projects.0.name', 'Alpha')
            ->has('tasks', 1)
            ->where('tasks.0.id', $task->id)
            ->where('tasks.0.title', 'Task A')
        );

    $this->actingAs($user)
        ->get(route('notes.edit', $note))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notes/edit', false)
            ->where('note.id', $note->id)
            ->where('note.title', 'Plan sprint')
            ->where('note.content', 'Sprint details')
            ->where('note.noteable_type', 'task')
            ->where('note.noteable_id', $task->id)
            ->where('note.noteable.label', 'Task A')
            ->has('projects', 1)
            ->where('projects.0.id', $project->id)
            ->has('tasks', 1)
            ->where('tasks.0.id', $task->id)
        );
});

test('an independent note can be created with only a title', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('notes.store'), ['title' => 'Quick note'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('notes.index'));

    $note = Note::query()->where('title', 'Quick note')->firstOrFail();

    expect($note->user_id)->toBe($user->id)
        ->and($note->content)->toBeNull()
        ->and($note->noteable_type)->toBeNull()
        ->and($note->noteable_id)->toBeNull()
        ->and($note->deleted_with_parent)->toBeFalse();
});

test('a note can be linked to a project or a task owned by the authenticated user', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create();

    $this->actingAs($user)
        ->post(route('notes.store'), [
            'title' => 'Project note',
            'content' => 'Attached to project',
            'noteable_type' => 'project',
            'noteable_id' => $project->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('notes.index'));

    $projectNote = Note::query()->where('title', 'Project note')->firstOrFail();

    expect($projectNote->content)->toBe('Attached to project')
        ->and($projectNote->noteable_type)->toBe(Project::class)
        ->and($projectNote->noteable_id)->toBe($project->id)
        ->and($projectNote->noteable)->toBeInstanceOf(Project::class);

    $this->actingAs($user)
        ->post(route('notes.store'), [
            'title' => 'Task note',
            'noteable_type' => 'task',
            'noteable_id' => $task->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('notes.index'));

    $taskNote = Note::query()->where('title', 'Task note')->firstOrFail();

    expect($taskNote->noteable_type)->toBe(Task::class)
        ->and($taskNote->noteable_id)->toBe($task->id)
        ->and($taskNote->noteable)->toBeInstanceOf(Task::class);
});

test('note validation rejects invalid fields and invalid targets', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create();
    $otherProject = Project::factory()->for($otherUser)->create();
    $otherTask = Task::factory()->for($otherUser)->for($otherProject)->create();
    $trashedProject = Project::factory()->for($user)->create();
    $trashedProject->delete();
    $trashedTask = Task::factory()->for($user)->for($project)->create();
    $trashedTask->delete();

    $this->actingAs($user)
        ->post(route('notes.store'), [])
        ->assertSessionHasErrors('title');

    $this->actingAs($user)
        ->post(route('notes.store'), [
            'title' => str_repeat('a', 256),
            'content' => ['not', 'a', 'string'],
            'noteable_type' => 'invalid',
            'noteable_id' => 'not-an-id',
        ])
        ->assertSessionHasErrors(['title', 'content', 'noteable_type', 'noteable_id']);

    $this->actingAs($user)
        ->post(route('notes.store'), [
            'title' => 'Missing id',
            'noteable_type' => 'project',
        ])
        ->assertSessionHasErrors('noteable_id');

    $this->actingAs($user)
        ->post(route('notes.store'), [
            'title' => 'Missing type',
            'noteable_id' => $project->id,
        ])
        ->assertSessionHasErrors('noteable_type');

    $this->actingAs($user)
        ->post(route('notes.store'), [
            'title' => 'TaskFlash target',
            'noteable_type' => 'task_flash',
            'noteable_id' => $task->id,
        ])
        ->assertSessionHasErrors('noteable_type');

    $this->actingAs($user)
        ->post(route('notes.store'), [
            'title' => 'Other project',
            'noteable_type' => 'project',
            'noteable_id' => $otherProject->id,
        ])
        ->assertSessionHasErrors('noteable_id');

    $this->actingAs($user)
        ->post(route('notes.store'), [
            'title' => 'Other task',
            'noteable_type' => 'task',
            'noteable_id' => $otherTask->id,
        ])
        ->assertSessionHasErrors('noteable_id');

    $this->actingAs($user)
        ->post(route('notes.store'), [
            'title' => 'Trashed project',
            'noteable_type' => 'project',
            'noteable_id' => $trashedProject->id,
        ])
        ->assertSessionHasErrors('noteable_id');

    $this->actingAs($user)
        ->post(route('notes.store'), [
            'title' => 'Trashed task',
            'noteable_type' => 'task',
            'noteable_id' => $trashedTask->id,
        ])
        ->assertSessionHasErrors('noteable_id');

    expect(Note::query()->count())->toBe(0);
});

test('updating a note partially keeps its target unchanged', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $note = Note::factory()->for($user)->for($project, 'noteable')->create([
        'title' => 'Old title',
        'content' => 'Old content',
    ]);

    $this->actingAs($user)
        ->patch(route('notes.update', $note), [
            'title' => 'New title',
            'content' => 'New content',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('notes.index'));

    $note->refresh();

    expect($note->title)->toBe('New title')
        ->and($note->content)->toBe('New content')
        ->and($note->noteable_type)->toBe(Project::class)
        ->and($note->noteable_id)->toBe($project->id);
});

test('a note target can be changed or cleared', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create();
    $note = Note::factory()->for($user)->for($project, 'noteable')->create();

    $this->actingAs($user)
        ->patch(route('notes.update', $note), [
            'noteable_type' => 'task',
            'noteable_id' => $task->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('notes.index'));

    $note->refresh();

    expect($note->noteable_type)->toBe(Task::class)
        ->and($note->noteable_id)->toBe($task->id);

    $this->actingAs($user)
        ->patch(route('notes.update', $note), [
            'noteable_type' => null,
            'noteable_id' => null,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('notes.index'));

    $note->refresh();

    expect($note->noteable_type)->toBeNull()
        ->and($note->noteable_id)->toBeNull();

    $this->actingAs($user)
        ->patch(route('notes.update', $note), [
            'noteable_type' => 'project',
            'noteable_id' => $project->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('notes.index'));

    $note->refresh();

    expect($note->noteable_type)->toBe(Project::class)
        ->and($note->noteable_id)->toBe($project->id);
});

test('note update validation rejects invalid targets and keeps the note unchanged', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $note = Note::factory()->for($user)->for($project, 'noteable')->create([
        'title' => 'Keep me',
    ]);

    $otherProject = Project::factory()->for(User::factory()->create())->create();
    $trashedTask = Task::factory()->for($user)->for($project)->create();
    $trashedTask->delete();

    $this->actingAs($user)
        ->patch(route('notes.update', $note), ['noteable_id' => $project->id])
        ->assertSessionHasErrors('noteable_type');

    $this->actingAs($user)
        ->patch(route('notes.update', $note), ['noteable_type' => 'project'])
        ->assertSessionHasErrors('noteable_id');

    $this->actingAs($user)
        ->patch(route('notes.update', $note), [
            'noteable_type' => null,
            'noteable_id' => $project->id,
        ])
        ->assertSessionHasErrors('noteable_id');

    $this->actingAs($user)
        ->patch(route('notes.update', $note), [
            'noteable_type' => 'project',
            'noteable_id' => $otherProject->id,
        ])
        ->assertSessionHasErrors('noteable_id');

    $this->actingAs($user)
        ->patch(route('notes.update', $note), [
            'noteable_type' => 'task',
            'noteable_id' => $trashedTask->id,
        ])
        ->assertSessionHasErrors('noteable_id');

    $this->actingAs($user)
        ->patch(route('notes.update', $note), [
            'title' => str_repeat('a', 256),
            'content' => ['not', 'a', 'string'],
        ])
        ->assertSessionHasErrors(['title', 'content']);

    $note->refresh();

    expect($note->title)->toBe('Keep me')
        ->and($note->noteable_type)->toBe(Project::class)
        ->and($note->noteable_id)->toBe($project->id);
});

test('other users cannot edit, update, or delete a note', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $note = Note::factory()->for($owner)->create(['title' => 'Owner note']);

    $this->actingAs($other)
        ->get(route('notes.edit', $note))
        ->assertForbidden();

    $this->actingAs($other)
        ->patch(route('notes.update', $note), ['title' => 'Hijacked'])
        ->assertForbidden();

    $this->actingAs($other)
        ->delete(route('notes.destroy', $note))
        ->assertForbidden();

    $note->refresh();

    expect($note->title)->toBe('Owner note')
        ->and($note->trashed())->toBeFalse();
});

test('a trashed note cannot be edited or updated', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    $note->delete();

    $this->actingAs($user)
        ->get(route('notes.edit', $note))
        ->assertNotFound();

    $this->actingAs($user)
        ->patch(route('notes.update', $note), ['title' => 'Updated'])
        ->assertNotFound();
});
