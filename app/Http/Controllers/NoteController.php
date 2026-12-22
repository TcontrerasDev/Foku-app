<?php

namespace App\Http\Controllers;

use App\Http\Requests\Notes\StoreNoteRequest;
use App\Http\Requests\Notes\UpdateNoteRequest;
use App\Models\Note;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    /**
     * Display the user's notes.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Note::class);

        $notes = $request->user()->notes()
            ->with('noteable')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Note $note): array => $this->noteData($note))
            ->all();

        return Inertia::render('notes/index', [
            'notes' => $notes,
        ]);
    }

    /**
     * Show the form for creating a note.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Note::class);

        return Inertia::render('notes/create', [
            'projects' => $this->projectOptions($request->user()),
            'tasks' => $this->taskOptions($request->user()),
        ]);
    }

    /**
     * Store a newly created note.
     */
    public function store(StoreNoteRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $note = $user->notes()->make(Arr::only($validated, ['title', 'content']));
        $target = $this->resolveNoteable(
            $user,
            $validated['noteable_type'] ?? null,
            $validated['noteable_id'] ?? null,
        );

        if ($target !== null) {
            $note->noteable()->associate($target);
        }

        $note->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note created.')]);

        return to_route('notes.index');
    }

    /**
     * Show the form for editing the note.
     */
    public function edit(Request $request, Note $note): Response
    {
        Gate::authorize('update', $note);

        $note->load('noteable');

        return Inertia::render('notes/edit', [
            'note' => $this->noteData($note),
            'projects' => $this->projectOptions($request->user()),
            'tasks' => $this->taskOptions($request->user()),
        ]);
    }

    /**
     * Update the note.
     */
    public function update(UpdateNoteRequest $request, Note $note): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $note->fill(Arr::only($validated, ['title', 'content']));

        if (array_key_exists('noteable_type', $validated)) {
            $target = $this->resolveNoteable(
                $user,
                $validated['noteable_type'],
                $validated['noteable_id'] ?? null,
            );

            if ($target === null) {
                $note->noteable()->dissociate();
            } else {
                $note->noteable()->associate($target);
            }
        }

        $note->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note updated.')]);

        return to_route('notes.index');
    }

    /**
     * Move the note to the trash.
     */
    public function destroy(Note $note): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $note->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note moved to trash.')]);

        return to_route('notes.index');
    }

    /**
     * Display the user's trashed notes.
     */
    public function trash(Request $request): Response
    {
        Gate::authorize('viewAny', Note::class);

        $notes = $request->user()->notes()
            ->onlyTrashed()
            ->where('deleted_with_parent', false)
            ->where(function (Builder $query): void {
                $query->whereNull('noteable_type')
                    ->orWhereHasMorph('noteable', [Project::class, Task::class]);
            })
            ->with('noteable')
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Note $note): array => [
                'id' => $note->id,
                'title' => $note->title,
                'noteable_type' => $this->noteableType($note->noteable_type),
                'noteable_id' => $note->noteable_id,
                'noteable' => $this->noteableSummary($note),
                'deleted_at' => $note->deleted_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('notes/trash', [
            'notes' => $notes,
        ]);
    }

    /**
     * Restore a trashed note.
     */
    public function restore(Note $note): RedirectResponse
    {
        Gate::authorize('restore', $note);

        if ($note->deleted_with_parent) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Notes deleted with their parent must be restored from the parent trash.'),
            ]);

            return to_route('notes.trash');
        }

        if (! $this->hasActiveTarget($note)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('The note cannot be restored while its parent is in the trash.'),
            ]);

            return to_route('notes.trash');
        }

        $note->restore();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note restored.')]);

        return to_route('notes.trash');
    }

    /**
     * Permanently delete a note.
     */
    public function forceDestroy(Note $note): RedirectResponse
    {
        Gate::authorize('forceDelete', $note);

        if ($note->deleted_with_parent) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Notes deleted with their parent must be managed from the parent trash.'),
            ]);

            return to_route('notes.trash');
        }

        if (! $this->hasActiveTarget($note)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('The note cannot be permanently deleted while its parent is in the trash.'),
            ]);

            return to_route('notes.trash');
        }

        $note->forceDelete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note permanently deleted.')]);

        return to_route('notes.trash');
    }

    /**
     * Resolve the validated target to an active model owned by the user.
     */
    private function resolveNoteable(User $user, mixed $type, mixed $id): Project|Task|null
    {
        if ($type === 'project') {
            return Project::query()
                ->whereKey($id)
                ->where('user_id', $user->id)
                ->firstOrFail();
        }

        if ($type === 'task') {
            return Task::query()
                ->whereKey($id)
                ->where('user_id', $user->id)
                ->firstOrFail();
        }

        return null;
    }

    /**
     * Determine whether an independent note or an active parent backs the note.
     */
    private function hasActiveTarget(Note $note): bool
    {
        if ($note->noteable_type === null && $note->noteable_id === null) {
            return true;
        }

        if ($note->noteable_type === Project::class) {
            return Project::query()
                ->whereKey($note->noteable_id)
                ->where('user_id', $note->user_id)
                ->exists();
        }

        if ($note->noteable_type === Task::class) {
            return Task::query()
                ->whereKey($note->noteable_id)
                ->where('user_id', $note->user_id)
                ->exists();
        }

        return false;
    }

    /**
     * Get the note data for Inertia props.
     *
     * @return array{
     *     id: int,
     *     title: string,
     *     content: string|null,
     *     noteable_type: string|null,
     *     noteable_id: int|null,
     *     noteable: array{id: int, type: string, label: string}|null
     * }
     */
    private function noteData(Note $note): array
    {
        return [
            'id' => $note->id,
            'title' => $note->title,
            'content' => $note->content,
            'noteable_type' => $this->noteableType($note->noteable_type),
            'noteable_id' => $note->noteable_id,
            'noteable' => $this->noteableSummary($note),
        ];
    }

    /**
     * Convert a stored morph class to its public slug.
     */
    private function noteableType(?string $type): ?string
    {
        return match ($type) {
            Project::class => 'project',
            Task::class => 'task',
            default => null,
        };
    }

    /**
     * Get a compact summary of the note's parent.
     *
     * @return array{id: int, type: string, label: string}|null
     */
    private function noteableSummary(Note $note): ?array
    {
        $parent = $note->noteable;

        return match (true) {
            $parent instanceof Project => [
                'id' => $parent->id,
                'type' => 'project',
                'label' => $parent->name,
            ],
            $parent instanceof Task => [
                'id' => $parent->id,
                'type' => 'task',
                'label' => $parent->title,
            ],
            default => null,
        };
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

    /**
     * Get the user's active tasks as selectable options.
     *
     * @return array<int, array{id: int, title: string}>
     */
    private function taskOptions(User $user): array
    {
        return $user->tasks()
            ->whereHas('project')
            ->orderBy('title')
            ->get(['id', 'title'])
            ->map(fn (Task $task): array => [
                'id' => $task->id,
                'title' => $task->title,
            ])
            ->values()
            ->all();
    }
}
