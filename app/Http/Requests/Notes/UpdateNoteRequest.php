<?php

namespace App\Http\Requests\Notes;

use App\Models\Note;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateNoteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $note = $this->route('note');

        return $note instanceof Note && ($this->user()?->can('update', $note) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'nullable', 'string'],
            'noteable_type' => ['sometimes', 'nullable', 'string', Rule::in(['project', 'task'])],
            'noteable_id' => ['sometimes', 'nullable', 'integer'],
        ];
    }

    /**
     * Validate the optional polymorphic target when it is present in the request.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $hasType = $this->exists('noteable_type');
            $hasId = $this->exists('noteable_id');

            if (! $hasType && ! $hasId) {
                return;
            }

            if (! $hasType) {
                $validator->errors()->add(
                    'noteable_type',
                    __('A noteable type is required when a noteable id is provided.'),
                );

                return;
            }

            $type = $this->input('noteable_type');
            $id = $this->input('noteable_id');

            if ($type === null || $type === '') {
                if ($id !== null && $id !== '') {
                    $validator->errors()->add(
                        'noteable_id',
                        __('A noteable id must be empty when the note is independent.'),
                    );
                }

                return;
            }

            if ($id === null || $id === '') {
                $validator->errors()->add(
                    'noteable_id',
                    __('A noteable id is required when a noteable type is provided.'),
                );

                return;
            }

            if ($validator->errors()->hasAny(['noteable_type', 'noteable_id'])) {
                return;
            }

            if (! $this->noteableExists($type, $id)) {
                $validator->errors()->add('noteable_id', __('The selected noteable is invalid.'));
            }
        });
    }

    /**
     * Determine whether the target exists, is active, and belongs to the user.
     */
    private function noteableExists(mixed $type, mixed $id): bool
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return false;
        }

        return match ($type) {
            'project' => Project::query()
                ->whereKey($id)
                ->where('user_id', $user->id)
                ->exists(),
            'task' => Task::query()
                ->whereKey($id)
                ->where('user_id', $user->id)
                ->exists(),
            default => false,
        };
    }
}
