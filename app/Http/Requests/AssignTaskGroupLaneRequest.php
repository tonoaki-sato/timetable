<?php

namespace App\Http\Requests;

use App\Models\TaskGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AssignTaskGroupLaneRequest extends FormRequest
{
    public function authorize(): bool
    {
        $taskGroup = $this->route('taskGroup');

        return $taskGroup instanceof TaskGroup
            ? ($this->user()?->can('update', $taskGroup) ?? false)
            : ($this->user()?->can('update', TaskGroup::class) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $laneId = $this->input('lane_id');
        $this->merge([
            'lane_id' => ($laneId === '' || $laneId === null) ? null : (int) $laneId,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'lane_id' => ['nullable', 'integer', 'exists:lanes,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lane_id' => '担当班',
        ];
    }
}
