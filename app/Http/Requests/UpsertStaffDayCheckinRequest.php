<?php

namespace App\Http\Requests;

use App\Enums\StaffAttendanceStatus;
use App\Models\EditionSection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertStaffDayCheckinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', EditionSection::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'target_date' => ['required', 'date'],
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
            'attendance_status' => ['sometimes', 'string', Rule::in(StaffAttendanceStatus::values())],
            'badge_distributed' => ['sometimes', 'boolean'],
            'happi_distributed' => ['sometimes', 'boolean'],
            'materials_distributed' => ['sometimes', 'boolean'],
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
            'target_date' => '対象日',
            'staff_id' => 'スタッフ',
            'attendance_status' => '出席状況',
            'badge_distributed' => '名札配布',
            'happi_distributed' => '陣羽織配布',
            'materials_distributed' => '資料配布',
            'notes' => '受付メモ',
        ];
    }
}
