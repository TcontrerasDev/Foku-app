<?php

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected to login from project routes', function () {
    $project = Project::factory()->create();

    $this->get(route('projects.index'))->assertRedirect(route('login'));
    $this->get(route('projects.create'))->assertRedirect(route('login'));
    $this->post(route('projects.store'), ['name' => 'Project'])->assertRedirect(route('login'));
    $this->get(route('projects.edit', $project))->assertRedirect(route('login'));
    $this->patch(route('projects.update', $project), ['name' => 'Project'])->assertRedirect(route('login'));
    $this->delete(route('projects.destroy', $project))->assertRedirect(route('login'));
    $this->get(route('projects.trash'))->assertRedirect(route('login'));
    $this->patch(route('projects.restore', $project))->assertRedirect(route('login'));
    $this->delete(route('projects.force-destroy', $project))->assertRedirect(route('login'));
});

test('projects index only lists the authenticated user projects with their categories', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user)->create(['name' => 'Work']);
    $project = Project::factory()->for($user)->create([
        'name' => 'Website',
        'description' => 'Company website',
    ]);
    $project->categories()->attach($category);

    Project::factory()->for(User::factory()->create())->create(['name' => 'Other project']);

    $this->actingAs($user)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/index', false)
            ->has('projects', 1)
            ->where('projects.0.id', $project->id)
            ->where('projects.0.name', 'Website')
            ->where('projects.0.description', 'Company website')
            ->where('projects.0.categories.0.id', $category->id)
            ->where('projects.0.categories.0.name', 'Work')
        );
});

test('project create and edit pages include the user category options', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user)->create(['name' => 'Personal']);
    Category::factory()->for(User::factory()->create())->create(['name' => 'Other category']);
    $project = Project::factory()->for($user)->create(['name' => 'Planner']);
    $project->categories()->attach($category);

    $this->actingAs($user)
        ->get(route('projects.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/create', false)
            ->has('categories', 1)
            ->where('categories.0.id', $category->id)
            ->where('categories.0.name', 'Personal')
        );

    $this->actingAs($user)
        ->get(route('projects.edit', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/edit', false)
            ->where('project.id', $project->id)
            ->where('project.name', 'Planner')
            ->where('project.categories.0.id', $category->id)
            ->has('categories', 1)
        );
});

test('a project can be created with categories belonging to the user', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user)->create();

    $response = $this->actingAs($user)->post(route('projects.store'), [
        'name' => 'New project',
        'description' => 'Project description',
        'categories' => [$category->id],
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('projects.index'));

    $project = Project::query()->where('name', 'New project')->firstOrFail();

    expect($project->user_id)->toBe($user->id)
        ->and($project->description)->toBe('Project description')
        ->and($project->categories->pluck('id')->all())->toBe([$category->id]);
});

test('project validation rejects missing names and categories from other users', function () {
    $user = User::factory()->create();
    $otherCategory = Category::factory()->for(User::factory()->create())->create();

    $this->actingAs($user)
        ->post(route('projects.store'), [
            'name' => '',
            'categories' => [$otherCategory->id],
        ])
        ->assertSessionHasErrors(['name', 'categories.0']);

    expect(Project::query()->count())->toBe(0);
});

test('a project can be updated and its categories synced', function () {
    $user = User::factory()->create();
    $oldCategory = Category::factory()->for($user)->create();
    $newCategory = Category::factory()->for($user)->create();
    $project = Project::factory()->for($user)->create(['name' => 'Old name']);
    $project->categories()->attach($oldCategory);

    $response = $this->actingAs($user)->patch(route('projects.update', $project), [
        'name' => 'New name',
        'description' => 'Updated description',
        'categories' => [$newCategory->id],
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('projects.index'));

    $project->refresh();

    expect($project->name)->toBe('New name')
        ->and($project->description)->toBe('Updated description')
        ->and($project->categories->pluck('id')->all())->toBe([$newCategory->id]);
});

test('updating a project without the categories key keeps its categories', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user)->create();
    $project = Project::factory()->for($user)->create(['name' => 'Old name']);
    $project->categories()->attach($category);

    $this->actingAs($user)
        ->patch(route('projects.update', $project), ['name' => 'New name'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('projects.index'));

    expect($project->refresh()->categories->pluck('id')->all())->toBe([$category->id]);
});

test('other users cannot view, update, or delete a project', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $project = Project::factory()->for($owner)->create(['name' => 'Owner project']);

    $this->actingAs($other)
        ->get(route('projects.edit', $project))
        ->assertForbidden();

    $this->actingAs($other)
        ->patch(route('projects.update', $project), ['name' => 'Hijacked'])
        ->assertForbidden();

    $this->actingAs($other)
        ->delete(route('projects.destroy', $project))
        ->assertForbidden();

    expect($project->refresh()->name)->toBe('Owner project')
        ->and($project->trashed())->toBeFalse();
});
