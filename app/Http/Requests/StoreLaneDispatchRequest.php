<?php

namespace App\Http\Requests;

use App\Models\EditionLane;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLaneDispatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', EditionLane::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $taskGroupId = $this->input('target_task_group_id');
        if ($taskGroupId === '' || $taskGroupId === null) {
            $this->merge(['target_task_group_id' => null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'target_date' => ['required', 'date'],
            'source_lane_id' => ['required', 'integer', 'exists:lanes,id'],
            'target_lane_id' => ['required', 'integer', 'exists:lanes,id', 'different:source_lane_id'],
            'target_task_group_id' => ['nullable', 'integer', 'exists:task_groups,id'],
            'staff_ids' => ['required', 'array', 'min:1'],
            'staff_ids.*' => ['required', 'integer', 'exists:staff,id'],
            'lane_request_id' => ['nullable', 'integer', 'exists:lane_requests,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'target_date' => '実施日',
            'source_lane_id' => '派遣元班',
            'target_lane_id' => '応援先班',
            'target_task_group_id' => '応援先タスクグループ',
            'staff_ids' => '派遣スタッフ',
            'lane_request_id' => '増員要請',
            'notes' => '連絡メモ',
        ];
    }
}
