<?php

namespace App\Http\Requests;

use App\Enums\LocationScheduleAvailabilityStatus;
use App\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLocationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $location = $this->route('location');

        return $location instanceof Location
            ? ($this->user()?->can('update', $location) ?? false)
            : ($this->user()?->can('update', Location::class) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $location = $this->route('location');
        $locationId = $location instanceof Location ? $location->id : $location;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('locations', 'name')->ignore($locationId)],
            'location_type_id' => ['required', 'exists:location_types,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_all_day' => ['boolean'],
            'is_active' => ['boolean'],
            'schedules' => ['nullable', 'array'],
            'schedules.*.id' => [
                'nullable',
                'integer',
                Rule::exists('location_schedules', 'id')->where('location_id', $locationId),
            ],
            'schedules.*.start_at' => ['required_with:schedules', 'date'],
            'schedules.*.end_at' => ['required_with:schedules', 'date', 'after:schedules.*.start_at'],
            'schedules.*.availability_status' => ['required_with:schedules', Rule::enum(LocationScheduleAvailabilityStatus::class)],
        ];
    }

    /**
     * バリデーションエラー表示用の属性名
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => '拠点名',
            'location_type_id' => '拠点タイプ',
            'notes' => '特記事項・備考',
            'schedules.*.start_at' => '利用開始日時',
            'schedules.*.end_at' => '利用終了日時',
            'schedules.*.availability_status' => '利用ステータス',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $filteredSchedules = null;
        if ($this->has('schedules') && is_array($this->input('schedules'))) {
            $filteredSchedules = array_values(array_filter($this->input('schedules'), function ($row) {
                return ! empty($row['start_at']) || ! empty($row['end_at']);
            }));
        }

        $mergeData = [
            'is_all_day' => $this->boolean('is_all_day'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ];

        if ($filteredSchedules !== null) {
            $mergeData['schedules'] = $filteredSchedules;
        }

        $this->merge($mergeData);
    }
}
