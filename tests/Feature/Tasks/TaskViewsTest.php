<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected to login from kanban and eisenhower views', function () {
    $this->get(route('tasks.kanban'))->assertRedirect(route('login'));
    $this->get(route('tasks.eisenhower'))->assertRedirect(route('login'));
});

test('kanban groups the user tasks by status and includes empty columns', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();

    $olderPending = Task::factory()->for($user)->for($project)->create([
        'title' => 'Older pending',
        'status' => TaskStatus::Pending,
        'created_at' => '2026-12-22 09:00:00',
    ]);
    $newerPending = Task::factory()->for($user)->for($project)->create([
        'title' => 'Newer pending',
        'status' => TaskStatus::Pending,
        'created_at' => '2026-12-22 11:00:00',
    ]);
    $inProgress = Task::factory()->for($user)->for($project)->create([
        'title' => 'Doing',
        'status' => TaskStatus::InProgress,
        'created_at' => '2026-12-22 10:00:00',
    ]);
    $completed = Task::factory()->for($user)->for($project)->completed()->create([
        'title' => 'Done',
        'created_at' => '2026-12-22 08:00:00',
    ]);

    $this->actingAs($user)
        ->get(route('tasks.kanban'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/kanban', false)
            ->has('columns.pending', 2)
            ->where('columns.pending.0.id', $newerPending->id)
            ->where('columns.pending.0.project.id', $project->id)
            ->where('columns.pending.0.project.name', $project->name)
            ->where('columns.pending.0.status', 'pending')
            ->where('columns.pending.1.id', $olderPending->id)
            ->has('columns.in_progress', 1)
            ->where('columns.in_progress.0.id', $inProgress->id)
            ->where('columns.in_progress.0.status', 'in_progress')
            ->has('columns.completed', 1)
            ->where('columns.completed.0.id', $completed->id)
            ->where('columns.completed.0.status', 'completed')
            ->has('filters')
            ->has('projects', 1)
            ->where('projects.0.id', $project->id)
        );

    $emptyUser = User::factory()->create();
    $emptyProject = Project::factory()->for($emptyUser)->create();
    Task::factory()->for($emptyUser)->for($emptyProject)->create([
        'status' => TaskStatus::Pending,
    ]);

    $this->actingAs($emptyUser)
        ->get(route('tasks.kanban'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/kanban', false)
            ->has('columns.pending', 1)
            ->has('columns.in_progress', 0)
            ->has('columns.completed', 0)
        );
});

test('eisenhower groups the user tasks by importance and urgency and includes empty quadrants', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();

    $importantUrgent = Task::factory()->for($user)->for($project)->create([
        'is_important' => true,
        'is_urgent' => true,
    ]);
    $importantNotUrgent = Task::factory()->for($user)->for($project)->create([
        'is_important' => true,
        'is_urgent' => false,
    ]);
    $notImportantUrgent = Task::factory()->for($user)->for($project)->create([
        'is_important' => false,
        'is_urgent' => true,
    ]);
    $notImportantNotUrgent = Task::factory()->for($user)->for($project)->create([
        'is_important' => false,
        'is_urgent' => false,
    ]);

    $this->actingAs($user)
        ->get(route('tasks.eisenhower'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/eisenhower', false)
            ->has('quadrants.important_urgent', 1)
            ->where('quadrants.important_urgent.0.id', $importantUrgent->id)
            ->where('quadrants.important_urgent.0.is_important', true)
            ->where('quadrants.important_urgent.0.is_urgent', true)
            ->has('quadrants.important_not_urgent', 1)
            ->where('quadrants.important_not_urgent.0.id', $importantNotUrgent->id)
            ->has('quadrants.not_important_urgent', 1)
            ->where('quadrants.not_important_urgent.0.id', $notImportantUrgent->id)
            ->has('quadrants.not_important_not_urgent', 1)
            ->where('quadrants.not_important_not_urgent.0.id', $notImportantNotUrgent->id)
            ->has('filters')
            ->has('projects', 1)
            ->where('projects.0.id', $project->id)
        );

    $emptyUser = User::factory()->create();
    $emptyProject = Project::factory()->for($emptyUser)->create();
    Task::factory()->for($emptyUser)->for($emptyProject)->create([
        'is_important' => true,
        'is_urgent' => true,
    ]);

    $this->actingAs($emptyUser)
        ->get(route('tasks.eisenhower'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/eisenhower', false)
            ->has('quadrants.important_urgent', 1)
            ->has('quadrants.important_not_urgent', 0)
            ->has('quadrants.not_important_urgent', 0)
            ->has('quadrants.not_important_not_urgent', 0)
        );
});

test('kanban and eisenhower exclude trashed tasks, other users tasks and tasks in trashed projects', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $trashedProject = Project::factory()->for($user)->create();

    $visible = Task::factory()->for($user)->for($project)->create([
        'status' => TaskStatus::Pending,
        'is_important' => true,
        'is_urgent' => true,
    ]);

    $trashedTask = Task::factory()->for($user)->for($project)->create();
    $trashedTask->delete();

    $orphanTask = Task::factory()->for($user)->for($trashedProject)->create();
    $trashedProject->delete();

    $otherUser = User::factory()->create();
    $otherProject = Project::factory()->for($otherUser)->create();
    Task::factory()->for($otherUser)->for($otherProject)->create([
        'status' => TaskStatus::Pending,
        'is_important' => true,
        'is_urgent' => true,
    ]);

    $this->actingAs($user)
        ->get(route('tasks.kanban'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/kanban', false)
            ->has('columns.pending', 1)
            ->where('columns.pending.0.id', $visible->id)
            ->has('columns.in_progress', 0)
            ->has('columns.completed', 0)
            ->has('projects', 1)
            ->where('projects.0.id', $project->id)
        );

    $this->actingAs($user)
        ->get(route('tasks.eisenhower'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/eisenhower', false)
            ->has('quadrants.important_urgent', 1)
            ->where('quadrants.important_urgent.0.id', $visible->id)
            ->has('quadrants.important_not_urgent', 0)
            ->has('quadrants.not_important_urgent', 0)
            ->has('quadrants.not_important_not_urgent', 0)
        );

    expect($orphanTask->exists)->toBeTrue();
});

test('kanban and eisenhower reuse task filters and expose normalized filters and project options', function () {
    $user = User::factory()->create();
    $alpha = Project::factory()->for($user)->create(['name' => 'Alpha']);
    $beta = Project::factory()->for($user)->create(['name' => 'Beta']);
    $trashedProject = Project::factory()->for($user)->create(['name' => 'Trashed']);
    $trashedProject->delete();
    Project::factory()->for(User::factory()->create())->create(['name' => 'Other']);

    $matching = Task::factory()->for($user)->for($alpha)->create([
        'title' => 'Write release notes',
        'description' => 'Prepare the release',
        'status' => TaskStatus::InProgress,
        'is_important' => true,
        'is_urgent' => false,
    ]);
    Task::factory()->for($user)->for($beta)->create([
        'title' => 'Write release notes',
        'description' => 'Prepare the release',
        'status' => TaskStatus::InProgress,
        'is_important' => true,
        'is_urgent' => false,
    ]);
    Task::factory()->for($user)->for($alpha)->create([
        'title' => 'Unrelated',
        'description' => 'Something else',
        'status' => TaskStatus::InProgress,
        'is_important' => true,
        'is_urgent' => false,
    ]);

    $filters = [
        'search' => '  release  ',
        'project_id' => $alpha->id,
        'is_important' => '1',
        'is_urgent' => '0',
    ];

    $this->actingAs($user)
        ->get(route('tasks.kanban', $filters))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/kanban', false)
            ->has('columns.pending', 0)
            ->has('columns.in_progress', 1)
            ->where('columns.in_progress.0.id', $matching->id)
            ->has('columns.completed', 0)
            ->where('filters.search', 'release')
            ->where('filters.status', null)
            ->where('filters.project_id', $alpha->id)
            ->where('filters.is_important', true)
            ->where('filters.is_urgent', false)
            ->has('projects', 2)
            ->where('projects.0.id', $alpha->id)
            ->where('projects.0.name', 'Alpha')
            ->where('projects.1.id', $beta->id)
            ->where('projects.1.name', 'Beta')
        );

    $this->actingAs($user)
        ->get(route('tasks.eisenhower', $filters))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/eisenhower', false)
            ->has('quadrants.important_urgent', 0)
            ->has('quadrants.important_not_urgent', 1)
            ->where('quadrants.important_not_urgent.0.id', $matching->id)
            ->has('quadrants.not_important_urgent', 0)
            ->has('quadrants.not_important_not_urgent', 0)
            ->where('filters.search', 'release')
            ->where('filters.project_id', $alpha->id)
            ->where('filters.is_important', true)
            ->where('filters.is_urgent', false)
            ->has('projects', 2)
        );

    $this->actingAs($user)
        ->get(route('tasks.kanban', ['project_id' => $trashedProject->id]))
        ->assertSessionHasErrors('project_id');

    $this->actingAs($user)
        ->get(route('tasks.eisenhower', ['is_important' => 'maybe']))
        ->assertSessionHasErrors('is_important');
});
