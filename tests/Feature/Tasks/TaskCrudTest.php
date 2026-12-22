<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected to login from task routes', function () {
    $task = Task::factory()->create();

    $this->get(route('tasks.index'))->assertRedirect(route('login'));
    $this->get(route('tasks.create'))->assertRedirect(route('login'));
    $this->post(route('tasks.store'), ['title' => 'Task'])->assertRedirect(route('login'));
    $this->get(route('tasks.edit', $task))->assertRedirect(route('login'));
    $this->patch(route('tasks.update', $task), ['title' => 'Task'])->assertRedirect(route('login'));
    $this->patch(route('tasks.status', $task), ['status' => 'completed'])->assertRedirect(route('login'));
    $this->delete(route('tasks.destroy', $task))->assertRedirect(route('login'));
    $this->get(route('tasks.trash'))->assertRedirect(route('login'));
    $this->patch(route('tasks.restore', $task))->assertRedirect(route('login'));
    $this->delete(route('tasks.force-destroy', $task))->assertRedirect(route('login'));
});

test('tasks index only lists the authenticated user active tasks with their project', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['name' => 'Website']);
    $task = Task::factory()->for($user)->for($project)->create([
        'title' => 'Write docs',
        'description' => 'Document the API',
        'status' => TaskStatus::InProgress,
        'is_important' => true,
        'is_urgent' => false,
        'due_date' => '2026-12-31',
        'completed_at' => null,
    ]);
    $trashedTask = Task::factory()->for($user)->for($project)->create();
    $trashedTask->delete();

    $otherUser = User::factory()->create();
    $otherProject = Project::factory()->for($otherUser)->create();
    Task::factory()->for($otherUser)->for($otherProject)->create();

    $this->actingAs($user)
        ->get(route('tasks.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 1)
            ->where('tasks.0.id', $task->id)
            ->where('tasks.0.project_id', $project->id)
            ->where('tasks.0.project.id', $project->id)
            ->where('tasks.0.project.name', 'Website')
            ->where('tasks.0.title', 'Write docs')
            ->where('tasks.0.description', 'Document the API')
            ->where('tasks.0.status', 'in_progress')
            ->where('tasks.0.is_important', true)
            ->where('tasks.0.is_urgent', false)
            ->where('tasks.0.due_date', '2026-12-31')
            ->where('tasks.0.completed_at', null)
        );
});

test('task create and edit pages include only the user active project options', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['name' => 'Alpha']);
    $trashedProject = Project::factory()->for($user)->create(['name' => 'Trashed']);
    $trashedProject->delete();
    Project::factory()->for(User::factory()->create())->create(['name' => 'Other']);

    $task = Task::factory()->for($user)->for($project)->create([
        'title' => 'Plan sprint',
        'status' => TaskStatus::Pending,
        'due_date' => '2026-12-31',
    ]);

    $this->actingAs($user)
        ->get(route('tasks.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/create', false)
            ->has('projects', 1)
            ->where('projects.0.id', $project->id)
            ->where('projects.0.name', 'Alpha')
        );

    $this->actingAs($user)
        ->get(route('tasks.edit', $task))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/edit', false)
            ->where('task.id', $task->id)
            ->where('task.project_id', $project->id)
            ->where('task.project.id', $project->id)
            ->where('task.title', 'Plan sprint')
            ->where('task.status', 'pending')
            ->where('task.due_date', '2026-12-31')
            ->has('projects', 1)
            ->where('projects.0.id', $project->id)
        );
});

test('a task can be created with all its fields and belongs to the authenticated user', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('tasks.store'), [
            'project_id' => $project->id,
            'title' => 'New task',
            'description' => 'Task details',
            'status' => 'in_progress',
            'is_important' => true,
            'is_urgent' => false,
            'due_date' => '2026-12-31',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('tasks.index'));

    $task = Task::query()->where('title', 'New task')->firstOrFail();

    expect($task->user_id)->toBe($user->id)
        ->and($task->project_id)->toBe($project->id)
        ->and($task->description)->toBe('Task details')
        ->and($task->status)->toBe(TaskStatus::InProgress)
        ->and($task->is_important)->toBeTrue()
        ->and($task->is_urgent)->toBeFalse()
        ->and($task->due_date?->toDateString())->toBe('2026-12-31')
        ->and($task->completed_at)->toBeNull();
});

test('a task created with only required fields uses the default values', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('tasks.store'), [
            'project_id' => $project->id,
            'title' => 'Minimal task',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('tasks.index'));

    $task = Task::query()->where('title', 'Minimal task')->firstOrFail();

    expect($task->description)->toBeNull()
        ->and($task->status)->toBe(TaskStatus::Pending)
        ->and($task->is_important)->toBeFalse()
        ->and($task->is_urgent)->toBeFalse()
        ->and($task->due_date)->toBeNull()
        ->and($task->completed_at)->toBeNull();
});

test('a task created as completed gets a completed_at timestamp', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('tasks.store'), [
            'project_id' => $project->id,
            'title' => 'Done task',
            'status' => 'completed',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('tasks.index'));

    $task = Task::query()->where('title', 'Done task')->firstOrFail();

    expect($task->status)->toBe(TaskStatus::Completed)
        ->and($task->completed_at)->not->toBeNull();
});

test('task validation rejects missing fields and invalid values', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('tasks.store'), [])
        ->assertSessionHasErrors(['project_id', 'title']);

    $this->actingAs($user)
        ->post(route('tasks.store'), [
            'project_id' => $project->id,
            'title' => str_repeat('a', 256),
            'description' => 123,
            'status' => 'invalid',
            'is_important' => 'yes please',
            'is_urgent' => 'no thanks',
            'due_date' => 'not-a-date',
        ])
        ->assertSessionHasErrors([
            'title',
            'description',
            'status',
            'is_important',
            'is_urgent',
            'due_date',
        ]);

    expect(Task::query()->count())->toBe(0);
});

test('a task must belong to an active project of the authenticated user', function () {
    $user = User::factory()->create();
    $otherProject = Project::factory()->for(User::factory()->create())->create();
    $trashedProject = Project::factory()->for($user)->create();
    $trashedProject->delete();
    $task = Task::factory()->for($user)->for($trashedProject)->create();

    $this->actingAs($user)
        ->post(route('tasks.store'), [
            'project_id' => $otherProject->id,
            'title' => 'Foreign project task',
        ])
        ->assertSessionHasErrors('project_id');

    $this->actingAs($user)
        ->post(route('tasks.store'), [
            'project_id' => $trashedProject->id,
            'title' => 'Trashed project task',
        ])
        ->assertSessionHasErrors('project_id');

    $this->actingAs($user)
        ->patch(route('tasks.update', $task), [
            'project_id' => $otherProject->id,
        ])
        ->assertSessionHasErrors('project_id');

    expect(Task::query()->count())->toBe(1);
});

test('a task can be updated and completed_at follows the status', function () {
    $user = User::factory()->create();
    $oldProject = Project::factory()->for($user)->create();
    $newProject = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($oldProject)->create([
        'title' => 'Old title',
        'status' => TaskStatus::Pending,
    ]);

    $this->actingAs($user)
        ->patch(route('tasks.update', $task), [
            'project_id' => $newProject->id,
            'title' => 'New title',
            'description' => 'Updated description',
            'status' => 'completed',
            'is_important' => true,
            'is_urgent' => true,
            'due_date' => '2027-01-15',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('tasks.index'));

    $task->refresh();

    expect($task->project_id)->toBe($newProject->id)
        ->and($task->title)->toBe('New title')
        ->and($task->description)->toBe('Updated description')
        ->and($task->status)->toBe(TaskStatus::Completed)
        ->and($task->is_important)->toBeTrue()
        ->and($task->is_urgent)->toBeTrue()
        ->and($task->due_date?->toDateString())->toBe('2027-01-15')
        ->and($task->completed_at)->not->toBeNull();
});

test('updating a single task field keeps the other fields unchanged', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create([
        'title' => 'Keep title',
        'status' => TaskStatus::InProgress,
        'is_important' => false,
        'is_urgent' => true,
    ]);

    $this->actingAs($user)
        ->patch(route('tasks.update', $task), ['is_important' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('tasks.index'));

    $task->refresh();

    expect($task->title)->toBe('Keep title')
        ->and($task->project_id)->toBe($project->id)
        ->and($task->status)->toBe(TaskStatus::InProgress)
        ->and($task->is_important)->toBeTrue()
        ->and($task->is_urgent)->toBeTrue()
        ->and($task->completed_at)->toBeNull();
});

test('moving a completed task out of completed clears completed_at', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->completed()->create();

    $this->actingAs($user)
        ->patch(route('tasks.update', $task), ['status' => 'pending'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('tasks.index'));

    $task->refresh();

    expect($task->status)->toBe(TaskStatus::Pending)
        ->and($task->completed_at)->toBeNull();
});

test('task status can be updated and completed_at follows the status', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create([
        'status' => TaskStatus::Pending,
        'completed_at' => null,
    ]);

    $this->actingAs($user)
        ->from(route('tasks.index'))
        ->patch(route('tasks.status', $task), ['status' => 'completed'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('tasks.index'));

    $task->refresh();

    expect($task->status)->toBe(TaskStatus::Completed)
        ->and($task->completed_at)->not->toBeNull();

    $this->actingAs($user)
        ->from(route('tasks.index'))
        ->patch(route('tasks.status', $task), ['status' => 'in_progress'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('tasks.index'));

    $task->refresh();

    expect($task->status)->toBe(TaskStatus::InProgress)
        ->and($task->completed_at)->toBeNull();
});

test('task status validation rejects invalid statuses', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create();

    $this->actingAs($user)
        ->patch(route('tasks.status', $task), ['status' => 'invalid'])
        ->assertSessionHasErrors('status');

    expect($task->refresh()->status)->toBe(TaskStatus::Pending);
});

test('other users cannot view, update, change status, or delete a task', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $project = Project::factory()->for($owner)->create();
    $task = Task::factory()->for($owner)->for($project)->create([
        'title' => 'Owner task',
        'status' => TaskStatus::Pending,
    ]);

    $this->actingAs($other)
        ->get(route('tasks.edit', $task))
        ->assertForbidden();

    $this->actingAs($other)
        ->patch(route('tasks.update', $task), ['title' => 'Hijacked'])
        ->assertForbidden();

    $this->actingAs($other)
        ->patch(route('tasks.status', $task), ['status' => 'completed'])
        ->assertForbidden();

    $this->actingAs($other)
        ->delete(route('tasks.destroy', $task))
        ->assertForbidden();

    $task->refresh();

    expect($task->title)->toBe('Owner task')
        ->and($task->status)->toBe(TaskStatus::Pending)
        ->and($task->trashed())->toBeFalse();
});
