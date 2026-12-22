<?php

use App\Models\Category;
use App\Models\Note;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('deleting a project moves it and its active tasks and notes to the trash', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['name' => 'Project']);
    $task = Task::factory()->for($user)->for($project)->create();
    $individuallyTrashedTask = Task::factory()->for($user)->for($project)->create();
    $individuallyTrashedTask->delete();

    $projectNote = Note::factory()->for($user)->for($project, 'noteable')->create();
    $taskNote = Note::factory()->for($user)->for($task, 'noteable')->create();
    $individuallyTrashedNote = Note::factory()->for($user)->for($task, 'noteable')->create();
    $individuallyTrashedNote->delete();

    $otherProject = Project::factory()->for(User::factory()->create())->create();
    $otherTask = Task::factory()->for($otherProject->user)->for($otherProject)->create();

    $this->actingAs($user)
        ->delete(route('projects.destroy', $project))
        ->assertRedirect(route('projects.index'));

    $freshProject = Project::withTrashed()->findOrFail($project->id);
    $freshTask = Task::withTrashed()->findOrFail($task->id);
    $freshTrashedTask = Task::withTrashed()->findOrFail($individuallyTrashedTask->id);
    $freshProjectNote = Note::withTrashed()->findOrFail($projectNote->id);
    $freshTaskNote = Note::withTrashed()->findOrFail($taskNote->id);
    $freshTrashedNote = Note::withTrashed()->findOrFail($individuallyTrashedNote->id);

    expect($freshProject->trashed())->toBeTrue()
        ->and($freshTask->trashed())->toBeTrue()
        ->and($freshTask->deleted_with_project)->toBeTrue()
        ->and($freshTrashedTask->trashed())->toBeTrue()
        ->and($freshTrashedTask->deleted_with_project)->toBeFalse()
        ->and($freshProjectNote->trashed())->toBeTrue()
        ->and($freshProjectNote->deleted_with_parent)->toBeTrue()
        ->and($freshTaskNote->trashed())->toBeTrue()
        ->and($freshTaskNote->deleted_with_parent)->toBeTrue()
        ->and($freshTrashedNote->trashed())->toBeTrue()
        ->and($freshTrashedNote->deleted_with_parent)->toBeFalse()
        ->and(Project::withTrashed()->findOrFail($otherProject->id)->trashed())->toBeFalse()
        ->and(Task::withTrashed()->findOrFail($otherTask->id)->trashed())->toBeFalse();
});

test('projects trash page only lists the authenticated user trashed projects', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['name' => 'My trashed project']);
    $project->delete();

    $otherProject = Project::factory()->for(User::factory()->create())->create();
    $otherProject->delete();

    $this->actingAs($user)
        ->get(route('projects.trash'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/trash', false)
            ->has('projects', 1)
            ->where('projects.0.id', $project->id)
            ->where('projects.0.name', 'My trashed project')
        );
});

test('restoring a project restores only tasks and notes that were deleted with it', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['name' => 'Project']);
    $task = Task::factory()->for($user)->for($project)->create();
    $individuallyTrashedTask = Task::factory()->for($user)->for($project)->create();
    $individuallyTrashedTask->delete();

    $projectNote = Note::factory()->for($user)->for($project, 'noteable')->create();
    $individuallyTrashedProjectNote = Note::factory()->for($user)->for($project, 'noteable')->create();
    $individuallyTrashedProjectNote->delete();
    $taskNote = Note::factory()->for($user)->for($task, 'noteable')->create();
    $individuallyTrashedNote = Note::factory()->for($user)->for($task, 'noteable')->create();
    $individuallyTrashedNote->delete();

    $this->actingAs($user)->delete(route('projects.destroy', $project));

    $this->actingAs($user)
        ->patch(route('projects.restore', $project))
        ->assertRedirect(route('projects.trash'));

    $freshProject = Project::withTrashed()->findOrFail($project->id);
    $freshTask = Task::withTrashed()->findOrFail($task->id);
    $freshTrashedTask = Task::withTrashed()->findOrFail($individuallyTrashedTask->id);
    $freshProjectNote = Note::withTrashed()->findOrFail($projectNote->id);
    $freshTaskNote = Note::withTrashed()->findOrFail($taskNote->id);
    $freshTrashedProjectNote = Note::withTrashed()->findOrFail($individuallyTrashedProjectNote->id);
    $freshTrashedNote = Note::withTrashed()->findOrFail($individuallyTrashedNote->id);

    expect($freshProject->trashed())->toBeFalse()
        ->and($freshTask->trashed())->toBeFalse()
        ->and($freshTask->deleted_with_project)->toBeFalse()
        ->and($freshProjectNote->trashed())->toBeFalse()
        ->and($freshProjectNote->deleted_with_parent)->toBeFalse()
        ->and($freshTaskNote->trashed())->toBeFalse()
        ->and($freshTaskNote->deleted_with_parent)->toBeFalse()
        ->and($freshTrashedTask->trashed())->toBeTrue()
        ->and($freshTrashedProjectNote->trashed())->toBeTrue()
        ->and($freshTrashedNote->trashed())->toBeTrue();
});

test('force deleting a project removes its tasks, notes, and category links permanently', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user)->create();
    $project = Project::factory()->for($user)->create();
    $project->categories()->attach($category);
    $task = Task::factory()->for($user)->for($project)->create();
    $projectNote = Note::factory()->for($user)->for($project, 'noteable')->create();
    $taskNote = Note::factory()->for($user)->for($task, 'noteable')->create();

    $individuallyTrashedTask = Task::factory()->for($user)->for($project)->create();
    $trashedTaskNote = Note::factory()->for($user)->for($individuallyTrashedTask, 'noteable')->create();
    $individuallyTrashedTask->delete();
    $trashedTaskNote->delete();

    $this->actingAs($user)->delete(route('projects.destroy', $project));

    $this->actingAs($user)
        ->delete(route('projects.force-destroy', $project))
        ->assertRedirect(route('projects.trash'));

    expect(Project::withTrashed()->find($project->id))->toBeNull()
        ->and(Task::withTrashed()->find($task->id))->toBeNull()
        ->and(Task::withTrashed()->find($individuallyTrashedTask->id))->toBeNull()
        ->and(Note::withTrashed()->find($projectNote->id))->toBeNull()
        ->and(Note::withTrashed()->find($taskNote->id))->toBeNull()
        ->and(Note::withTrashed()->find($trashedTaskNote->id))->toBeNull()
        ->and(DB::table('foku_category_project')->where('project_id', $project->id)->exists())->toBeFalse()
        ->and(Category::find($category->id))->not->toBeNull();
});

test('other users cannot restore or permanently delete a trashed project', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $project = Project::factory()->for($owner)->create();
    $project->delete();

    $this->actingAs($other)
        ->patch(route('projects.restore', $project))
        ->assertForbidden();

    $this->actingAs($other)
        ->delete(route('projects.force-destroy', $project))
        ->assertForbidden();

    expect(Project::withTrashed()->findOrFail($project->id)->trashed())->toBeTrue();
});
