<?php

namespace App\Http\Requests;

use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Support\Validation\TimetableLaneValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkStoreTimetableLanesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', TimetableLane::class) ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $parentTimetableLaneId = $this->input('parent_timetable_lane_id');
        if ($parentTimetableLaneId === '') {
            $this->merge(['parent_timetable_lane_id' => null]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Timetable|null $timetable */
        $timetable = $this->route('timetable');
        $timetableId = $timetable?->id;

        return [
            'lane_ids' => ['required', 'array', 'min:1'],
            'lane_ids.*' => ['required', 'integer', 'distinct', Rule::exists('lanes', 'id')->where('is_active', true)],
            'parent_timetable_lane_id' => TimetableLaneValidationRules::parentTimetableLaneRules($timetableId),
        ];
    }

    /**
     * 属性名の日本語化
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lane_ids' => '追加する担当班',
            'lane_ids.*' => '追加する担当班',
            'parent_timetable_lane_id' => '親班（指揮系統）',
        ];
    }

    /**
     * カスタムエラーメッセージ
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lane_ids.required' => '追加する担当班を1つ以上選択してください。',
            'lane_ids.min' => '追加する担当班を1つ以上選択してください。',
        ];
    }
}
