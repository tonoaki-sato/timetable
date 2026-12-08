<?php

namespace App\Http\Requests;

use App\Models\Timetable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTimetableLaneDispatchRequest extends FormRequest
{
    /**
     * 認可判定
     */
    public function authorize(): bool
    {
        $timetable = $this->route('timetable');

        return $timetable instanceof Timetable
            ? ($this->user()?->can('update', $timetable) ?? false)
            : false;
    }

    /**
     * staff_id 単一指定にも対応できるよう staff_ids 配列へ正規化
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('staff_ids') && $this->filled('staff_id')) {
            $this->merge([
                'staff_ids' => [$this->integer('staff_id')],
            ]);
        }

        if ($this->has('lane_request_id') && $this->input('lane_request_id') === '') {
            $this->merge(['lane_request_id' => null]);
        }
    }

    /**
     * バリデーションルール
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $timetable = $this->route('timetable');
        $timetableId = $timetable instanceof Timetable ? (int) $timetable->id : 0;

        return [
            'source_timetable_lane_id' => [
                'required',
                'integer',
                Rule::exists('timetable_lanes', 'id')->where('timetable_id', $timetableId),
            ],
            'target_timetable_lane_id' => [
                'required',
                'integer',
                'different:source_timetable_lane_id',
                Rule::exists('timetable_lanes', 'id')->where('timetable_id', $timetableId),
            ],
            'staff_ids' => ['required', 'array', 'min:1'],
            'staff_ids.*' => ['required', 'integer', 'distinct', 'exists:staff,id'],
            'lane_request_id' => [
                'nullable',
                'integer',
                Rule::exists('lane_requests', 'id')->where('timetable_id', $timetableId),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'source_timetable_lane_id' => '派遣元班（本部）',
            'target_timetable_lane_id' => '応援先班',
            'staff_ids' => '応援メンバー',
            'staff_ids.*' => '応援メンバー',
            'lane_request_id' => '紐づく応援要請',
            'notes' => '集合・連絡メモ',
        ];
    }
}
