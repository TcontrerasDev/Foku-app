<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\TaskFlash;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected to login from task flash routes', function () {
    $taskFlash = TaskFlash::factory()->create();

    $this->get(route('task-flashes.index'))->assertRedirect(route('login'));
    $this->get(route('task-flashes.create'))->assertRedirect(route('login'));
    $this->post(route('task-flashes.store'), ['title' => 'Flash'])->assertRedirect(route('login'));
    $this->get(route('task-flashes.edit', $taskFlash))->assertRedirect(route('login'));
    $this->patch(route('task-flashes.update', $taskFlash), ['title' => 'Flash'])->assertRedirect(route('login'));
    $this->patch(route('task-flashes.status', $taskFlash), ['status' => 'completed'])->assertRedirect(route('login'));
    $this->post(route('task-flashes.convert', $taskFlash), ['project_id' => 1])->assertRedirect(route('login'));
    $this->delete(route('task-flashes.destroy', $taskFlash))->assertRedirect(route('login'));
    $this->get(route('task-flashes.trash'))->assertRedirect(route('login'));
    $this->patch(route('task-flashes.restore', $taskFlash))->assertRedirect(route('login'));
    $this->delete(route('task-flashes.force-destroy', $taskFlash))->assertRedirect(route('login'));
});

test('task flashes index only lists the authenticated user active task flashes and their project options', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['name' => 'Alpha']);
    $trashedProject = Project::factory()->for($user)->create(['name' => 'Trashed']);
    $trashedProject->delete();
    Project::factory()->for(User::factory()->create())->create(['name' => 'Other']);

    $taskFlash = TaskFlash::factory()->for($user)->create([
        'title' => 'Capture idea',
        'description' => 'Quick note',
        'status' => TaskStatus::InProgress,
        'is_important' => true,
        'is_urgent' => false,
        'due_date' => '2026-12-31',
        'completed_at' => null,
    ]);
    $trashedTaskFlash = TaskFlash::factory()->for($user)->create();
    $trashedTaskFlash->delete();
    TaskFlash::factory()->for(User::factory()->create())->create();

    $this->actingAs($user)
        ->get(route('task-flashes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('task-flashes/index', false)
            ->has('taskFlashes', 1)
            ->where('taskFlashes.0.id', $taskFlash->id)
            ->where('taskFlashes.0.title', 'Capture idea')
            ->where('taskFlashes.0.description', 'Quick note')
            ->where('taskFlashes.0.status', 'in_progress')
            ->where('taskFlashes.0.is_important', true)
            ->where('taskFlashes.0.is_urgent', false)
            ->where('taskFlashes.0.due_date', '2026-12-31')
            ->where('taskFlashes.0.completed_at', null)
            ->has('projects', 1)
            ->where('projects.0.id', $project->id)
            ->where('projects.0.name', 'Alpha')
        );
});

test('task flash create and edit pages render the expected props', function () {
    $user = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($user)->create([
        'title' => 'Plan sprint',
        'description' => 'Sprint details',
        'status' => TaskStatus::Pending,
        'is_important' => true,
        'is_urgent' => false,
        'due_date' => '2026-12-31',
    ]);

    $this->actingAs($user)
        ->get(route('task-flashes.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('task-flashes/create', false)
        );

    $this->actingAs($user)
        ->get(route('task-flashes.edit', $taskFlash))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('task-flashes/edit', false)
            ->where('taskFlash.id', $taskFlash->id)
            ->where('taskFlash.title', 'Plan sprint')
            ->where('taskFlash.description', 'Sprint details')
            ->where('taskFlash.status', 'pending')
            ->where('taskFlash.is_important', true)
            ->where('taskFlash.is_urgent', false)
            ->where('taskFlash.due_date', '2026-12-31')
            ->where('taskFlash.completed_at', null)
        );
});

test('a task flash can be created with all its fields and belongs to the authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('task-flashes.store'), [
            'title' => 'New flash',
            'description' => 'Flash details',
            'status' => 'in_progress',
            'is_important' => true,
            'is_urgent' => false,
            'due_date' => '2026-12-31',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('task-flashes.index'));

    $taskFlash = TaskFlash::query()->where('title', 'New flash')->firstOrFail();

    expect($taskFlash->user_id)->toBe($user->id)
        ->and($taskFlash->description)->toBe('Flash details')
        ->and($taskFlash->status)->toBe(TaskStatus::InProgress)
        ->and($taskFlash->is_important)->toBeTrue()
        ->and($taskFlash->is_urgent)->toBeFalse()
        ->and($taskFlash->due_date?->toDateString())->toBe('2026-12-31')
        ->and($taskFlash->completed_at)->toBeNull();
});

test('a task flash created with only required fields uses the default values', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('task-flashes.store'), ['title' => 'Minimal flash'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('task-flashes.index'));

    $taskFlash = TaskFlash::query()->where('title', 'Minimal flash')->firstOrFail();

    expect($taskFlash->description)->toBeNull()
        ->and($taskFlash->status)->toBe(TaskStatus::Pending)
        ->and($taskFlash->is_important)->toBeFalse()
        ->and($taskFlash->is_urgent)->toBeFalse()
        ->and($taskFlash->due_date)->toBeNull()
        ->and($taskFlash->completed_at)->toBeNull();
});

test('a task flash created as completed gets a completed_at timestamp', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('task-flashes.store'), [
            'title' => 'Done flash',
            'status' => 'completed',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('task-flashes.index'));

    $taskFlash = TaskFlash::query()->where('title', 'Done flash')->firstOrFail();

    expect($taskFlash->status)->toBe(TaskStatus::Completed)
        ->and($taskFlash->completed_at)->not->toBeNull();
});

test('task flash validation rejects missing fields and invalid values', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('task-flashes.store'), [])
        ->assertSessionHasErrors('title');

    $this->actingAs($user)
        ->post(route('task-flashes.store'), [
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

    expect(TaskFlash::query()->count())->toBe(0);
});

test('a task flash can be updated and completed_at follows the status', function () {
    $user = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($user)->create([
        'title' => 'Old flash',
        'status' => TaskStatus::Pending,
    ]);

    $this->actingAs($user)
        ->patch(route('task-flashes.update', $taskFlash), [
            'title' => 'New flash',
            'description' => 'Updated description',
            'status' => 'completed',
            'is_important' => true,
            'is_urgent' => true,
            'due_date' => '2027-01-15',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('task-flashes.index'));

    $taskFlash->refresh();

    expect($taskFlash->title)->toBe('New flash')
        ->and($taskFlash->description)->toBe('Updated description')
        ->and($taskFlash->status)->toBe(TaskStatus::Completed)
        ->and($taskFlash->is_important)->toBeTrue()
        ->and($taskFlash->is_urgent)->toBeTrue()
        ->and($taskFlash->due_date?->toDateString())->toBe('2027-01-15')
        ->and($taskFlash->completed_at)->not->toBeNull();
});

test('updating a single task flash field keeps the other fields unchanged', function () {
    $user = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($user)->create([
        'title' => 'Keep title',
        'status' => TaskStatus::InProgress,
        'is_important' => false,
        'is_urgent' => true,
    ]);

    $this->actingAs($user)
        ->patch(route('task-flashes.update', $taskFlash), ['is_important' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('task-flashes.index'));

    $taskFlash->refresh();

    expect($taskFlash->title)->toBe('Keep title')
        ->and($taskFlash->status)->toBe(TaskStatus::InProgress)
        ->and($taskFlash->is_important)->toBeTrue()
        ->and($taskFlash->is_urgent)->toBeTrue()
        ->and($taskFlash->completed_at)->toBeNull();
});

test('moving a completed task flash out of completed clears completed_at', function () {
    $user = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($user)->completed()->create();

    $this->actingAs($user)
        ->patch(route('task-flashes.update', $taskFlash), ['status' => 'pending'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('task-flashes.index'));

    $taskFlash->refresh();

    expect($taskFlash->status)->toBe(TaskStatus::Pending)
        ->and($taskFlash->completed_at)->toBeNull();
});

test('task flash status can be updated and completed_at follows the status', function () {
    $user = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($user)->create([
        'status' => TaskStatus::Pending,
        'completed_at' => null,
    ]);

    $this->actingAs($user)
        ->from(route('task-flashes.index'))
        ->patch(route('task-flashes.status', $taskFlash), ['status' => 'completed'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('task-flashes.index'));

    $taskFlash->refresh();

    expect($taskFlash->status)->toBe(TaskStatus::Completed)
        ->and($taskFlash->completed_at)->not->toBeNull();

    $this->actingAs($user)
        ->from(route('task-flashes.index'))
        ->patch(route('task-flashes.status', $taskFlash), ['status' => 'in_progress'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('task-flashes.index'));

    $taskFlash->refresh();

    expect($taskFlash->status)->toBe(TaskStatus::InProgress)
        ->and($taskFlash->completed_at)->toBeNull();
});

test('task flash status validation rejects invalid statuses', function () {
    $user = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($user)->create();

    $this->actingAs($user)
        ->patch(route('task-flashes.status', $taskFlash), ['status' => 'invalid'])
        ->assertSessionHasErrors('status');

    expect($taskFlash->refresh()->status)->toBe(TaskStatus::Pending);
});

test('other users cannot view, update, change status, or delete a task flash', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($owner)->create([
        'title' => 'Owner flash',
        'status' => TaskStatus::Pending,
    ]);

    $this->actingAs($other)
        ->get(route('task-flashes.edit', $taskFlash))
        ->assertForbidden();

    $this->actingAs($other)
        ->patch(route('task-flashes.update', $taskFlash), ['title' => 'Hijacked'])
        ->assertForbidden();

    $this->actingAs($other)
        ->patch(route('task-flashes.status', $taskFlash), ['status' => 'completed'])
        ->assertForbidden();

    $this->actingAs($other)
        ->delete(route('task-flashes.destroy', $taskFlash))
        ->assertForbidden();

    $taskFlash->refresh();

    expect($taskFlash->title)->toBe('Owner flash')
        ->and($taskFlash->status)->toBe(TaskStatus::Pending)
        ->and($taskFlash->trashed())->toBeFalse();
});
