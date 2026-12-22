<?php

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('tasks can be searched by title or description within the authenticated user tasks', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();

    $titleMatch = Task::factory()->for($user)->for($project)->create([
        'title' => 'Write docs',
        'description' => 'API guide',
    ]);
    $descriptionMatch = Task::factory()->for($user)->for($project)->create([
        'title' => 'Review pull request',
        'description' => 'Write docs for the endpoints',
    ]);
    Task::factory()->for($user)->for($project)->create([
        'title' => 'Buy milk',
        'description' => 'Groceries',
    ]);

    $trashedTask = Task::factory()->for($user)->for($project)->create(['title' => 'Write docs old']);
    $trashedTask->delete();

    $otherUser = User::factory()->create();
    $otherProject = Project::factory()->for($otherUser)->create();
    Task::factory()->for($otherUser)->for($otherProject)->create(['title' => 'Write docs']);

    $this->actingAs($user)
        ->get(route('tasks.index', ['search' => '  DOCS  ']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 2)
            ->where('tasks.0.id', $descriptionMatch->id)
            ->where('tasks.1.id', $titleMatch->id)
            ->where('filters.search', 'DOCS')
        );

    $this->actingAs($user)
        ->get(route('tasks.index', ['search' => 'endpoints']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 1)
            ->where('tasks.0.id', $descriptionMatch->id)
        );
});

test('tasks can be filtered by status and invalid statuses are rejected', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();

    $pending = Task::factory()->for($user)->for($project)->create(['status' => TaskStatus::Pending]);
    $inProgress = Task::factory()->for($user)->for($project)->create(['status' => TaskStatus::InProgress]);
    $completed = Task::factory()->for($user)->for($project)->create(['status' => TaskStatus::Completed]);

    $this->actingAs($user)
        ->get(route('tasks.index', ['status' => 'in_progress']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 1)
            ->where('tasks.0.id', $inProgress->id)
            ->where('filters.status', 'in_progress')
        );

    $this->actingAs($user)
        ->get(route('tasks.index', ['status' => 'pending']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 1)
            ->where('tasks.0.id', $pending->id)
        );

    $this->actingAs($user)
        ->get(route('tasks.index', ['status' => 'completed']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 1)
            ->where('tasks.0.id', $completed->id)
        );

    $this->actingAs($user)
        ->get(route('tasks.index', ['status' => 'invalid']))
        ->assertSessionHasErrors('status');
});

test('tasks can be filtered by project and only own active projects are accepted', function () {
    $user = User::factory()->create();
    $alpha = Project::factory()->for($user)->create(['name' => 'Alpha']);
    $beta = Project::factory()->for($user)->create(['name' => 'Beta']);

    $alphaTask = Task::factory()->for($user)->for($alpha)->create();
    $betaTask = Task::factory()->for($user)->for($beta)->create();

    $otherProject = Project::factory()->for(User::factory()->create())->create();
    $trashedProject = Project::factory()->for($user)->create();
    $trashedProject->delete();

    $this->actingAs($user)
        ->get(route('tasks.index', ['project_id' => $beta->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 1)
            ->where('tasks.0.id', $betaTask->id)
            ->where('filters.project_id', $beta->id)
        );

    $this->actingAs($user)
        ->get(route('tasks.index', ['project_id' => $alpha->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 1)
            ->where('tasks.0.id', $alphaTask->id)
        );

    $this->actingAs($user)
        ->get(route('tasks.index', ['project_id' => $otherProject->id]))
        ->assertSessionHasErrors('project_id');

    $this->actingAs($user)
        ->get(route('tasks.index', ['project_id' => $trashedProject->id]))
        ->assertSessionHasErrors('project_id');

    $this->actingAs($user)
        ->get(route('tasks.index', ['project_id' => 'not-an-id']))
        ->assertSessionHasErrors('project_id');
});

test('tasks can be filtered by importance and urgency', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();

    $importantUrgent = Task::factory()->for($user)->for($project)->create([
        'is_important' => true,
        'is_urgent' => true,
    ]);
    $importantOnly = Task::factory()->for($user)->for($project)->create([
        'is_important' => true,
        'is_urgent' => false,
    ]);
    $urgentOnly = Task::factory()->for($user)->for($project)->create([
        'is_important' => false,
        'is_urgent' => true,
    ]);
    $neither = Task::factory()->for($user)->for($project)->create([
        'is_important' => false,
        'is_urgent' => false,
    ]);

    $this->actingAs($user)
        ->get(route('tasks.index', ['is_important' => '1']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 2)
            ->where('tasks.0.id', $importantOnly->id)
            ->where('tasks.1.id', $importantUrgent->id)
            ->where('filters.is_important', true)
        );

    $this->actingAs($user)
        ->get(route('tasks.index', ['is_important' => '0']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 2)
            ->where('tasks.0.id', $neither->id)
            ->where('tasks.1.id', $urgentOnly->id)
            ->where('filters.is_important', false)
        );

    $this->actingAs($user)
        ->get(route('tasks.index', ['is_urgent' => 'true']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 2)
            ->where('tasks.0.id', $urgentOnly->id)
            ->where('tasks.1.id', $importantUrgent->id)
            ->where('filters.is_urgent', true)
        );

    $this->actingAs($user)
        ->get(route('tasks.index', [
            'is_important' => '1',
            'is_urgent' => '0',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 1)
            ->where('tasks.0.id', $importantOnly->id)
            ->where('filters.is_important', true)
            ->where('filters.is_urgent', false)
        );

    $this->actingAs($user)
        ->get(route('tasks.index', ['is_important' => 'maybe']))
        ->assertSessionHasErrors('is_important');
});

test('tasks can be filtered by due date range', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();

    $early = Task::factory()->for($user)->for($project)->create(['due_date' => '2026-12-20']);
    $middle = Task::factory()->for($user)->for($project)->create(['due_date' => '2026-12-25']);
    $late = Task::factory()->for($user)->for($project)->create(['due_date' => '2026-12-31']);
    Task::factory()->for($user)->for($project)->create(['due_date' => null]);

    $this->actingAs($user)
        ->get(route('tasks.index', [
            'due_date_from' => '2026-12-21',
            'due_date_to' => '2026-12-31',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 2)
            ->where('tasks.0.id', $late->id)
            ->where('tasks.1.id', $middle->id)
            ->where('filters.due_date_from', '2026-12-21')
            ->where('filters.due_date_to', '2026-12-31')
        );

    $this->actingAs($user)
        ->get(route('tasks.index', ['due_date_to' => '2026-12-25']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 2)
            ->where('tasks.0.id', $middle->id)
            ->where('tasks.1.id', $early->id)
        );

    $this->actingAs($user)
        ->get(route('tasks.index', [
            'due_date_from' => '2026-12-25',
            'due_date_to' => '2026-12-25',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 1)
            ->where('tasks.0.id', $middle->id)
        );

    $this->actingAs($user)
        ->get(route('tasks.index', ['due_date_from' => '31-12-2026']))
        ->assertSessionHasErrors('due_date_from');

    $this->actingAs($user)
        ->get(route('tasks.index', [
            'due_date_from' => '2026-12-31',
            'due_date_to' => '2026-12-01',
        ]))
        ->assertSessionHasErrors('due_date_to');
});

test('task filters can be combined and the index exposes normalized filters and project options', function () {
    $user = User::factory()->create();
    $alpha = Project::factory()->for($user)->create(['name' => 'Alpha']);
    $beta = Project::factory()->for($user)->create(['name' => 'Beta']);
    $trashedProject = Project::factory()->for($user)->create(['name' => 'Trashed']);
    $trashedProject->delete();
    Project::factory()->for(User::factory()->create())->create(['name' => 'Other']);

    $matching = Task::factory()->for($user)->for($alpha)->create([
        'title' => 'Write release notes',
        'description' => 'Prepare the release',
        'status' => TaskStatus::Pending,
        'is_important' => true,
        'is_urgent' => false,
        'due_date' => '2026-12-28',
    ]);
    Task::factory()->for($user)->for($alpha)->create([
        'title' => 'Write release notes draft',
        'description' => 'Prepare the release',
        'status' => TaskStatus::Completed,
        'is_important' => true,
        'is_urgent' => false,
        'due_date' => '2026-12-28',
    ]);
    Task::factory()->for($user)->for($beta)->create([
        'title' => 'Write release notes',
        'description' => 'Prepare the release',
        'status' => TaskStatus::Pending,
        'is_important' => true,
        'is_urgent' => false,
        'due_date' => '2026-12-28',
    ]);

    $this->actingAs($user)
        ->get(route('tasks.index', [
            'search' => '  release  ',
            'status' => 'pending',
            'project_id' => $alpha->id,
            'is_important' => '1',
            'is_urgent' => '0',
            'due_date_from' => '2026-12-01',
            'due_date_to' => '2026-12-31',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tasks/index', false)
            ->has('tasks', 1)
            ->where('tasks.0.id', $matching->id)
            ->where('filters.search', 'release')
            ->where('filters.status', 'pending')
            ->where('filters.project_id', $alpha->id)
            ->where('filters.is_important', true)
            ->where('filters.is_urgent', false)
            ->where('filters.due_date_from', '2026-12-01')
            ->where('filters.due_date_to', '2026-12-31')
            ->has('projects', 2)
            ->where('projects.0.id', $alpha->id)
            ->where('projects.0.name', 'Alpha')
            ->where('projects.1.id', $beta->id)
            ->where('projects.1.name', 'Beta')
        );
});
