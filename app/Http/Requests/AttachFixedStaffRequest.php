<?php

namespace App\Http\Requests;

use App\Models\Timetable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttachFixedStaffRequest extends FormRequest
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
     * バリデーションルール
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $timetable = $this->route('timetable');
        $timetableId = $timetable instanceof Timetable ? (int) $timetable->id : 0;

        return [
            'timetable_lane_id' => [
                'required',
                'integer',
                Rule::exists('timetable_lanes', 'id')->where('timetable_id', $timetableId),
            ],
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'timetable_lane_id' => '担当班',
            'staff_id' => 'スタッフ',
        ];
    }
}
