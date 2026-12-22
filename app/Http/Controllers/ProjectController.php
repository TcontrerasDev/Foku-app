<?php

namespace App\Http\Controllers;

use App\Actions\Projects\DeleteProject;
use App\Actions\Projects\ForceDeleteProject;
use App\Actions\Projects\RestoreProject;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    /**
     * Display the user's projects.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Project::class);

        $projects = $request->user()->projects()
            ->with('categories:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'description'])
            ->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'description' => $project->description,
                'categories' => $project->categories
                    ->map(fn (Category $category): array => [
                        'id' => $category->id,
                        'name' => $category->name,
                    ])
                    ->values()
                    ->all(),
            ])
            ->all();

        return Inertia::render('projects/index', [
            'projects' => $projects,
        ]);
    }

    /**
     * Show the form for creating a project.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Project::class);

        return Inertia::render('projects/create', [
            'categories' => $this->categoryOptions($request->user()),
        ]);
    }

    /**
     * Store a newly created project.
     */
    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        /** @var array<int, int> $categoryIds */
        $categoryIds = $validated['categories'] ?? [];
        unset($validated['categories']);

        DB::transaction(function () use ($request, $validated, $categoryIds): void {
            $project = $request->user()->projects()->create($validated);
            $project->categories()->sync($categoryIds);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project created.')]);

        return to_route('projects.index');
    }

    /**
     * Show the form for editing the project.
     */
    public function edit(Request $request, Project $project): Response
    {
        Gate::authorize('update', $project);

        $project->load('categories:id,name');

        return Inertia::render('projects/edit', [
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
                'description' => $project->description,
                'categories' => $project->categories
                    ->map(fn (Category $category): array => [
                        'id' => $category->id,
                        'name' => $category->name,
                    ])
                    ->values()
                    ->all(),
            ],
            'categories' => $this->categoryOptions($request->user()),
        ]);
    }

    /**
     * Update the project.
     */
    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($project, $validated): void {
            if (array_key_exists('categories', $validated)) {
                /** @var array<int, int> $categoryIds */
                $categoryIds = $validated['categories'] ?? [];
                unset($validated['categories']);

                $project->categories()->sync($categoryIds);
            }

            $project->update($validated);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project updated.')]);

        return to_route('projects.index');
    }

    /**
     * Move the project to the trash.
     */
    public function destroy(Request $request, Project $project, DeleteProject $deleteProject): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $deleteProject->handle($project);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project moved to trash.')]);

        return to_route('projects.index');
    }

    /**
     * Display the user's trashed projects.
     */
    public function trash(Request $request): Response
    {
        Gate::authorize('viewAny', Project::class);

        $projects = $request->user()->projects()
            ->onlyTrashed()
            ->orderByDesc('deleted_at')
            ->get(['id', 'name', 'description', 'deleted_at'])
            ->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'description' => $project->description,
                'deleted_at' => $project->deleted_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('projects/trash', [
            'projects' => $projects,
        ]);
    }

    /**
     * Restore a trashed project.
     */
    public function restore(Request $request, Project $project, RestoreProject $restoreProject): RedirectResponse
    {
        Gate::authorize('restore', $project);

        $restoreProject->handle($project);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project restored.')]);

        return to_route('projects.trash');
    }

    /**
     * Permanently delete a project.
     */
    public function forceDestroy(Request $request, Project $project, ForceDeleteProject $forceDeleteProject): RedirectResponse
    {
        Gate::authorize('forceDelete', $project);

        $forceDeleteProject->handle($project);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project permanently deleted.')]);

        return to_route('projects.trash');
    }

    /**
     * Get the user's categories as selectable options.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function categoryOptions(User $user): array
    {
        return $user->categories()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
            ])
            ->values()
            ->all();
    }
}
