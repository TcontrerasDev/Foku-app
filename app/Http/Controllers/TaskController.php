<?php

namespace App\Http\Controllers;

use App\Actions\Tasks\DeleteTask;
use App\Actions\Tasks\ForceDeleteTask;
use App\Actions\Tasks\ResolveTaskCompletion;
use App\Actions\Tasks\RestoreTask;
use App\Http\Requests\Tasks\IndexTaskRequest;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskStatusRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    /**
     * Display the user's tasks.
     */
    public function index(IndexTaskRequest $request): Response
    {
        Gate::authorize('viewAny', Task::class);

        $query = $request->user()->tasks()
            ->with('project:id,name')
            ->whereHas('project');

        $search = $request->searchTerm();

        if ($search !== null) {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $status = $request->statusFilter();

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        $projectId = $request->projectId();

        if ($projectId !== null) {
            $query->where('project_id', $projectId);
        }

        $isImportant = $request->isImportant();

        if ($isImportant !== null) {
            $query->where('is_important', $isImportant);
        }

        $isUrgent = $request->isUrgent();

        if ($isUrgent !== null) {
            $query->where('is_urgent', $isUrgent);
        }

        $dueDateFrom = $request->dueDateFrom();

        if ($dueDateFrom !== null) {
            $query->whereDate('due_date', '>=', $dueDateFrom);
        }

        $dueDateTo = $request->dueDateTo();

        if ($dueDateTo !== null) {
            $query->whereDate('due_date', '<=', $dueDateTo);
        }

        $tasks = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Task $task): array => $this->taskData($task))
            ->all();

        return Inertia::render('tasks/index', [
            'tasks' => $tasks,
            'filters' => $request->filters(),
            'projects' => $this->projectOptions($request->user()),
        ]);
    }

    /**
     * Show the form for creating a task.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Task::class);

        return Inertia::render('tasks/create', [
            'projects' => $this->projectOptions($request->user()),
        ]);
    }

    /**
     * Store a newly created task.
     */
    public function store(StoreTaskRequest $request, ResolveTaskCompletion $resolveCompletion): RedirectResponse
    {
        $data = $resolveCompletion->handle($request->validated());

        $request->user()->tasks()->create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task created.')]);

        return to_route('tasks.index');
    }

    /**
     * Show the form for editing the task.
     */
    public function edit(Request $request, Task $task): Response
    {
        Gate::authorize('update', $task);

        $task->load('project:id,name');

        return Inertia::render('tasks/edit', [
            'task' => $this->taskData($task),
            'projects' => $this->projectOptions($request->user()),
        ]);
    }

    /**
     * Update the task.
     */
    public function update(UpdateTaskRequest $request, Task $task, ResolveTaskCompletion $resolveCompletion): RedirectResponse
    {
        $data = $resolveCompletion->handle($request->validated(), $task);

        $task->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task updated.')]);

        return to_route('tasks.index');
    }

    /**
     * Update the status of the task.
     */
    public function updateStatus(UpdateTaskStatusRequest $request, Task $task, ResolveTaskCompletion $resolveCompletion): RedirectResponse
    {
        $data = $resolveCompletion->handle([
            'status' => $request->validated('status'),
        ], $task);

        $task->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task status updated.')]);

        return back();
    }

    /**
     * Move the task to the trash.
     */
    public function destroy(Request $request, Task $task, DeleteTask $deleteTask): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $deleteTask->handle($task);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task moved to trash.')]);

        return to_route('tasks.index');
    }

    /**
     * Display the user's trashed tasks.
     */
    public function trash(Request $request): Response
    {
        Gate::authorize('viewAny', Task::class);

        $tasks = $request->user()->tasks()
            ->onlyTrashed()
            ->with('project:id,name')
            ->where('deleted_with_project', false)
            ->whereHas('project')
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Task $task): array => [
                'id' => $task->id,
                'project' => [
                    'id' => $task->project->id,
                    'name' => $task->project->name,
                ],
                'title' => $task->title,
                'status' => $task->status->value,
                'deleted_at' => $task->deleted_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('tasks/trash', [
            'tasks' => $tasks,
        ]);
    }

    /**
     * Restore a trashed task.
     */
    public function restore(Request $request, Task $task, RestoreTask $restoreTask): RedirectResponse
    {
        Gate::authorize('restore', $task);

        if ($task->deleted_with_project || ! $task->project()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Tasks deleted with their project must be restored from the project trash.'),
            ]);

            return to_route('tasks.trash');
        }

        $restoreTask->handle($task);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task restored.')]);

        return to_route('tasks.trash');
    }

    /**
     * Permanently delete a task.
     */
    public function forceDestroy(Request $request, Task $task, ForceDeleteTask $forceDeleteTask): RedirectResponse
    {
        Gate::authorize('forceDelete', $task);

        if ($task->deleted_with_project || ! $task->project()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Tasks deleted with their project must be managed from the project trash.'),
            ]);

            return to_route('tasks.trash');
        }

        $forceDeleteTask->handle($task);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task permanently deleted.')]);

        return to_route('tasks.trash');
    }

    /**
     * Get the task data for Inertia props.
     *
     * @return array{
     *     id: int,
     *     project_id: int,
     *     project: array{id: int, name: string},
     *     title: string,
     *     description: string|null,
     *     status: string,
     *     is_important: bool,
     *     is_urgent: bool,
     *     due_date: string|null,
     *     completed_at: string|null
     * }
     */
    private function taskData(Task $task): array
    {
        return [
            'id' => $task->id,
            'project_id' => $task->project_id,
            'project' => [
                'id' => $task->project->id,
                'name' => $task->project->name,
            ],
            'title' => $task->title,
            'description' => $task->description,
            'status' => $task->status->value,
            'is_important' => $task->is_important,
            'is_urgent' => $task->is_urgent,
            'due_date' => $task->due_date?->toDateString(),
            'completed_at' => $task->completed_at?->toIso8601String(),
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
