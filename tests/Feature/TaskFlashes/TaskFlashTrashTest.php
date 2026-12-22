<?php

use App\Enums\TaskStatus;
use App\Models\TaskFlash;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('deleting a task flash moves it to the trash and hides it from the index', function () {
    $user = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($user)->create(['title' => 'Trash me']);

    $this->actingAs($user)
        ->delete(route('task-flashes.destroy', $taskFlash))
        ->assertRedirect(route('task-flashes.index'));

    expect(TaskFlash::find($taskFlash->id))->toBeNull()
        ->and(TaskFlash::withTrashed()->findOrFail($taskFlash->id)->trashed())->toBeTrue();
});

test('task flashes trash page only lists the authenticated user trashed task flashes', function () {
    $user = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($user)->create([
        'title' => 'My trashed flash',
        'status' => TaskStatus::Pending,
    ]);
    $taskFlash->delete();

    $otherTaskFlash = TaskFlash::factory()->for(User::factory()->create())->create();
    $otherTaskFlash->delete();

    $this->actingAs($user)
        ->get(route('task-flashes.trash'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('task-flashes/trash', false)
            ->has('taskFlashes', 1)
            ->where('taskFlashes.0.id', $taskFlash->id)
            ->where('taskFlashes.0.title', 'My trashed flash')
            ->where('taskFlashes.0.status', 'pending')
            ->where('taskFlashes.0.deleted_at', $taskFlash->deleted_at?->toIso8601String())
        );
});

test('restoring a trashed task flash brings it back to the active list', function () {
    $user = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($user)->create(['title' => 'Restore me']);
    $taskFlash->delete();

    $this->actingAs($user)
        ->patch(route('task-flashes.restore', $taskFlash))
        ->assertRedirect(route('task-flashes.trash'));

    expect(TaskFlash::find($taskFlash->id))->not->toBeNull()
        ->and(TaskFlash::withTrashed()->findOrFail($taskFlash->id)->trashed())->toBeFalse();
});

test('force deleting a task flash removes it permanently', function () {
    $user = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($user)->create();
    $taskFlash->delete();

    $this->actingAs($user)
        ->delete(route('task-flashes.force-destroy', $taskFlash))
        ->assertRedirect(route('task-flashes.trash'));

    expect(TaskFlash::withTrashed()->find($taskFlash->id))->toBeNull();
});

test('other users cannot restore or permanently delete a trashed task flash', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $taskFlash = TaskFlash::factory()->for($owner)->create();
    $taskFlash->delete();

    $this->actingAs($other)
        ->patch(route('task-flashes.restore', $taskFlash))
        ->assertForbidden();

    $this->actingAs($other)
        ->delete(route('task-flashes.force-destroy', $taskFlash))
        ->assertForbidden();

    expect(TaskFlash::withTrashed()->findOrFail($taskFlash->id)->trashed())->toBeTrue();
});
