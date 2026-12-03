<?php

namespace App\Http\Requests;

use App\Enums\ScheduleCategory;
use App\Enums\ScheduleStatus;
use App\Models\Schedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScheduleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $schedule = $this->route('schedule');

        return $schedule instanceof Schedule
            ? ($this->user()?->can('update', $schedule) ?? false)
            : false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in(ScheduleCategory::values())],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(ScheduleStatus::values())],
            'has_announcement' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string'],
            'staff_id' => ['nullable', 'integer', 'exists:staff,id'],
        ];
    }

    /**
     * バリデーションエラーメッセージの属性名
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'タイトル',
            'category' => '区分（カテゴリ）',
            'start_date' => '開始日',
            'end_date' => '終了日',
            'start_time' => '開始時刻',
            'end_time' => '終了時刻',
            'location' => '場所',
            'status' => 'ステータス',
            'has_announcement' => '共有告知',
            'description' => '詳細説明・議題',
            'staff_id' => '担当・主催スタッフ',
        ];
    }
}
