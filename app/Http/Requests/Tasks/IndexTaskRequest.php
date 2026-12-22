<?php

namespace App\Http\Requests\Tasks;

use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class IndexTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Task::class) ?? false;
    }

    /**
     * Normalize the search term before validation.
     */
    protected function prepareForValidation(): void
    {
        $search = $this->input('search');

        if (is_string($search)) {
            $search = trim($search);

            $this->merge(['search' => $search === '' ? null : $search]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(TaskStatus::class)],
            'project_id' => [
                'nullable',
                'integer',
                Rule::exists('foku_projects', 'id')
                    ->where('user_id', $this->user()->id)
                    ->whereNull('deleted_at'),
            ],
            'is_important' => ['nullable', Rule::in(['true', 'false', '1', '0'])],
            'is_urgent' => ['nullable', Rule::in(['true', 'false', '1', '0'])],
            'due_date_from' => ['nullable', 'date_format:Y-m-d'],
            'due_date_to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * Validate the due date range.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['due_date_from', 'due_date_to'])) {
                return;
            }

            $from = $this->input('due_date_from');
            $to = $this->input('due_date_to');

            if (is_string($from) && is_string($to) && $from !== '' && $to !== '' && $to < $from) {
                $validator->errors()->add(
                    'due_date_to',
                    __('The due date to must be a date after or equal to the due date from.'),
                );
            }
        });
    }

    /**
     * Get the normalized search term.
     */
    public function searchTerm(): ?string
    {
        $value = $this->validated('search');

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Get the requested task status.
     */
    public function statusFilter(): ?TaskStatus
    {
        $value = $this->validated('status');

        return is_string($value) && $value !== '' ? TaskStatus::from($value) : null;
    }

    /**
     * Get the requested project id.
     */
    public function projectId(): ?int
    {
        $value = $this->validated('project_id');

        return $value === null || $value === '' ? null : (int) $value;
    }

    /**
     * Get the importance filter.
     */
    public function isImportant(): ?bool
    {
        return $this->booleanFilter('is_important');
    }

    /**
     * Get the urgency filter.
     */
    public function isUrgent(): ?bool
    {
        return $this->booleanFilter('is_urgent');
    }

    /**
     * Get the minimum due date.
     */
    public function dueDateFrom(): ?string
    {
        $value = $this->validated('due_date_from');

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Get the maximum due date.
     */
    public function dueDateTo(): ?string
    {
        $value = $this->validated('due_date_to');

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Get the normalized filter values for Inertia props.
     *
     * @return array{
     *     search: string|null,
     *     status: string|null,
     *     project_id: int|null,
     *     is_important: bool|null,
     *     is_urgent: bool|null,
     *     due_date_from: string|null,
     *     due_date_to: string|null
     * }
     */
    public function filters(): array
    {
        return [
            'search' => $this->searchTerm(),
            'status' => $this->statusFilter()?->value,
            'project_id' => $this->projectId(),
            'is_important' => $this->isImportant(),
            'is_urgent' => $this->isUrgent(),
            'due_date_from' => $this->dueDateFrom(),
            'due_date_to' => $this->dueDateTo(),
        ];
    }

    /**
     * Normalize a validated boolean query parameter.
     */
    private function booleanFilter(string $key): ?bool
    {
        $value = $this->validated($key);

        if ($value === null || $value === '') {
            return null;
        }

        return in_array((string) $value, ['1', 'true'], true);
    }
}
