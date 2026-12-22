<?php

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected to login from category routes', function () {
    $category = Category::factory()->create();

    $this->get(route('categories.index'))->assertRedirect(route('login'));
    $this->get(route('categories.create'))->assertRedirect(route('login'));
    $this->post(route('categories.store'), ['name' => 'Category'])->assertRedirect(route('login'));
    $this->get(route('categories.edit', $category))->assertRedirect(route('login'));
    $this->patch(route('categories.update', $category), ['name' => 'Category'])->assertRedirect(route('login'));
    $this->delete(route('categories.destroy', $category))->assertRedirect(route('login'));
});

test('categories index only lists the authenticated user categories with their project counts', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user)->create(['name' => 'Work']);
    $project = Project::factory()->for($user)->create();
    $project->categories()->attach($category);
    $trashedProject = Project::factory()->for($user)->create();
    $trashedProject->categories()->attach($category);
    $trashedProject->delete();

    Category::factory()->for(User::factory()->create())->create(['name' => 'Other category']);

    $this->actingAs($user)
        ->get(route('categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('categories/index', false)
            ->has('categories', 1)
            ->where('categories.0.id', $category->id)
            ->where('categories.0.name', 'Work')
            ->where('categories.0.projects_count', 1)
        );
});

test('a category can be created and updated by its owner', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('categories.store'), ['name' => 'Freelance'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('categories.index'));

    $category = Category::query()->where('name', 'Freelance')->firstOrFail();
    expect($category->user_id)->toBe($user->id);

    $this->actingAs($user)
        ->get(route('categories.edit', $category))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('categories/edit', false)
            ->where('category.id', $category->id)
            ->where('category.name', 'Freelance')
        );

    $this->actingAs($user)
        ->patch(route('categories.update', $category), ['name' => 'Freelance updated'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('categories.index'));

    expect($category->refresh()->name)->toBe('Freelance updated');
});

test('category validation requires a name', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('categories.store'), ['name' => ''])
        ->assertSessionHasErrors('name');

    expect(Category::query()->count())->toBe(0);
});

test('other users cannot edit, update, or delete a category', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $category = Category::factory()->for($owner)->create(['name' => 'Owner category']);

    $this->actingAs($other)
        ->get(route('categories.edit', $category))
        ->assertForbidden();

    $this->actingAs($other)
        ->patch(route('categories.update', $category), ['name' => 'Hijacked'])
        ->assertForbidden();

    $this->actingAs($other)
        ->delete(route('categories.destroy', $category))
        ->assertForbidden();

    expect(Category::find($category->id)?->name)->toBe('Owner category');
});

test('deleting a category is permanent and keeps its projects', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user)->create();
    $project = Project::factory()->for($user)->create();
    $project->categories()->attach($category);

    $this->actingAs($user)
        ->delete(route('categories.destroy', $category))
        ->assertRedirect(route('categories.index'));

    expect(Category::find($category->id))->toBeNull()
        ->and(DB::table('foku_category_project')->where('category_id', $category->id)->exists())->toBeFalse()
        ->and(Project::find($project->id))->not->toBeNull();
});
