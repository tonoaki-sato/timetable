<?php

namespace App\Http\Requests;

use App\Models\TaskGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReorderTaskGroupsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', TaskGroup::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'task_group_ids' => ['required', 'array', 'min:1'],
            'task_group_ids.*' => ['required', 'integer', 'exists:task_groups,id'],
        ];
    }
}
