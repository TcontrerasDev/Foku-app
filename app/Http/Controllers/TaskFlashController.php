<?php

namespace App\Http\Controllers;

use App\Actions\TaskFlashes\ConvertTaskFlash;
use App\Actions\Tasks\ResolveTaskCompletion;
use App\Http\Requests\TaskFlashes\ConvertTaskFlashRequest;
use App\Http\Requests\TaskFlashes\StoreTaskFlashRequest;
use App\Http\Requests\TaskFlashes\UpdateTaskFlashRequest;
use App\Http\Requests\TaskFlashes\UpdateTaskFlashStatusRequest;
use App\Models\Project;
use App\Models\TaskFlash;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TaskFlashController extends Controller
{
    /**
     * Display the user's task flashes.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', TaskFlash::class);

        $taskFlashes = $request->user()->taskFlashes()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (TaskFlash $taskFlash): array => $this->taskFlashData($taskFlash))
            ->all();

        return Inertia::render('task-flashes/index', [
            'taskFlashes' => $taskFlashes,
            'projects' => $this->projectOptions($request->user()),
        ]);
    }

    /**
     * Show the form for creating a task flash.
     */
    public function create(): Response
    {
        Gate::authorize('create', TaskFlash::class);

        return Inertia::render('task-flashes/create');
    }

    /**
     * Store a newly created task flash.
     */
    public function store(StoreTaskFlashRequest $request, ResolveTaskCompletion $resolveCompletion): RedirectResponse
    {
        $data = $resolveCompletion->handle($request->validated());

        $request->user()->taskFlashes()->create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('TaskFlash created.')]);

        return to_route('task-flashes.index');
    }

    /**
     * Show the form for editing the task flash.
     */
    public function edit(TaskFlash $taskFlash): Response
    {
        Gate::authorize('update', $taskFlash);

        return Inertia::render('task-flashes/edit', [
            'taskFlash' => $this->taskFlashData($taskFlash),
        ]);
    }

    /**
     * Update the task flash.
     */
    public function update(UpdateTaskFlashRequest $request, TaskFlash $taskFlash, ResolveTaskCompletion $resolveCompletion): RedirectResponse
    {
        $data = $resolveCompletion->handle($request->validated(), $taskFlash);

        $taskFlash->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('TaskFlash updated.')]);

        return to_route('task-flashes.index');
    }

    /**
     * Update the status of the task flash.
     */
    public function updateStatus(UpdateTaskFlashStatusRequest $request, TaskFlash $taskFlash, ResolveTaskCompletion $resolveCompletion): RedirectResponse
    {
        $data = $resolveCompletion->handle([
            'status' => $request->validated('status'),
        ], $taskFlash);

        $taskFlash->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('TaskFlash status updated.')]);

        return back();
    }

    /**
     * Move the task flash to the trash.
     */
    public function destroy(TaskFlash $taskFlash): RedirectResponse
    {
        Gate::authorize('delete', $taskFlash);

        $taskFlash->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('TaskFlash moved to trash.')]);

        return to_route('task-flashes.index');
    }

    /**
     * Display the user's trashed task flashes.
     */
    public function trash(Request $request): Response
    {
        Gate::authorize('viewAny', TaskFlash::class);

        $taskFlashes = $request->user()->taskFlashes()
            ->onlyTrashed()
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (TaskFlash $taskFlash): array => [
                'id' => $taskFlash->id,
                'title' => $taskFlash->title,
                'status' => $taskFlash->status->value,
                'deleted_at' => $taskFlash->deleted_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('task-flashes/trash', [
            'taskFlashes' => $taskFlashes,
        ]);
    }

    /**
     * Restore a trashed task flash.
     */
    public function restore(TaskFlash $taskFlash): RedirectResponse
    {
        Gate::authorize('restore', $taskFlash);

        $taskFlash->restore();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('TaskFlash restored.')]);

        return to_route('task-flashes.trash');
    }

    /**
     * Permanently delete a task flash.
     */
    public function forceDestroy(TaskFlash $taskFlash): RedirectResponse
    {
        Gate::authorize('forceDelete', $taskFlash);

        $taskFlash->forceDelete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('TaskFlash permanently deleted.')]);

        return to_route('task-flashes.trash');
    }

    /**
     * Convert the task flash into a task assigned to one of the user's projects.
     */
    public function convert(ConvertTaskFlashRequest $request, TaskFlash $taskFlash, ConvertTaskFlash $convertTaskFlash): RedirectResponse
    {
        $project = Project::query()
            ->whereKey($request->validated('project_id'))
            ->firstOrFail();

        $task = $convertTaskFlash->handle($taskFlash, $project);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('TaskFlash converted to a task.')]);

        return to_route('tasks.edit', $task);
    }

    /**
     * Get the task flash data for Inertia props.
     *
     * @return array{
     *     id: int,
     *     title: string,
     *     description: string|null,
     *     status: string,
     *     is_important: bool,
     *     is_urgent: bool,
     *     due_date: string|null,
     *     completed_at: string|null
     * }
     */
    private function taskFlashData(TaskFlash $taskFlash): array
    {
        return [
            'id' => $taskFlash->id,
            'title' => $taskFlash->title,
            'description' => $taskFlash->description,
            'status' => $taskFlash->status->value,
            'is_important' => $taskFlash->is_important,
            'is_urgent' => $taskFlash->is_urgent,
            'due_date' => $taskFlash->due_date?->toDateString(),
            'completed_at' => $taskFlash->completed_at?->toIso8601String(),
        ];
    }

    /**
     * Get the user's active projects as selectable options.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function projectOptions(User $user): array
    {
        return $user->projects()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
            ])
            ->values()
            ->all();
    }
}
