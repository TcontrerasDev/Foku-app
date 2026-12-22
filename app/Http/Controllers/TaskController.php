<?php

namespace App\Http\Controllers;

use App\Actions\Tasks\DeleteTask;
use App\Actions\Tasks\FilterTasks;
use App\Actions\Tasks\ForceDeleteTask;
use App\Actions\Tasks\ResolveTaskCompletion;
use App\Actions\Tasks\RestoreTask;
use App\Enums\TaskStatus;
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
    public function index(IndexTaskRequest $request, FilterTasks $filterTasks): Response
    {
        Gate::authorize('viewAny', Task::class);

        $tasks = $this->taskQuery($request, $filterTasks)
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
     * Display the user's tasks grouped by status for the Kanban board.
     */
    public function kanban(IndexTaskRequest $request, FilterTasks $filterTasks): Response
    {
        Gate::authorize('viewAny', Task::class);

        $tasks = $this->taskQuery($request, $filterTasks)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $columns = [
            TaskStatus::Pending->value => $tasks
                ->filter(fn (Task $task): bool => $task->status === TaskStatus::Pending)
                ->map(fn (Task $task): array => $this->taskData($task))
                ->values()
                ->all(),
            TaskStatus::InProgress->value => $tasks
                ->filter(fn (Task $task): bool => $task->status === TaskStatus::InProgress)
                ->map(fn (Task $task): array => $this->taskData($task))
                ->values()
                ->all(),
            TaskStatus::Completed->value => $tasks
                ->filter(fn (Task $task): bool => $task->status === TaskStatus::Completed)
                ->map(fn (Task $task): array => $this->taskData($task))
                ->values()
                ->all(),
        ];

        return Inertia::render('tasks/kanban', [
            'columns' => $columns,
            'filters' => $request->filters(),
            'projects' => $this->projectOptions($request->user()),
        ]);
    }

    /**
     * Display the user's tasks grouped by importance and urgency for the Eisenhower matrix.
     */
    public function eisenhower(IndexTaskRequest $request, FilterTasks $filterTasks): Response
    {
        Gate::authorize('viewAny', Task::class);

        $tasks = $this->taskQuery($request, $filterTasks)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $quadrants = [
            'important_urgent' => $tasks
                ->filter(fn (Task $task): bool => $task->is_important && $task->is_urgent)
                ->map(fn (Task $task): array => $this->taskData($task))
                ->values()
                ->all(),
            'important_not_urgent' => $tasks
                ->filter(fn (Task $task): bool => $task->is_important && ! $task->is_urgent)
                ->map(fn (Task $task): array => $this->taskData($task))
                ->values()
                ->all(),
            'not_important_urgent' => $tasks
                ->filter(fn (Task $task): bool => ! $task->is_important && $task->is_urgent)
                ->map(fn (Task $task): array => $this->taskData($task))
                ->values()
                ->all(),
            'not_important_not_urgent' => $tasks
                ->filter(fn (Task $task): bool => ! $task->is_important && ! $task->is_urgent)
                ->map(fn (Task $task): array => $this->taskData($task))
                ->values()
                ->all(),
        ];

        return Inertia::render('tasks/eisenhower', [
            'quadrants' => $quadrants,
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
     * Build the filtered query for the user's active tasks.
     *
     * @return Builder<Task>
     */
    private function taskQuery(IndexTaskRequest $request, FilterTasks $filterTasks): Builder
    {
        $query = $request->user()->tasks()->getQuery()
            ->with('project:id,name')
            ->whereHas('project');

        return $filterTasks->handle($query, $request->filters());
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
