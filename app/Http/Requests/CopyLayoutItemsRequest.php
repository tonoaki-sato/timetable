<?php

namespace App\Http\Requests;

use App\Models\LayoutMap;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CopyLayoutItemsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', LayoutMap::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'overwrite' => $this->boolean('overwrite'),
            'copy_map_placements' => $this->boolean('copy_map_placements'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $targetTimetable = $this->route('timetable');
        $targetId = is_object($targetTimetable) ? $targetTimetable->id : $targetTimetable;

        return [
            'source_timetable_id' => [
                'required',
                'integer',
                Rule::exists('timetables', 'id'),
                Rule::notIn([$targetId]),
            ],
            'overwrite' => ['nullable', 'boolean'],
            'copy_map_placements' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'source_timetable_id' => '複製元の運行日程',
            'overwrite' => '既存配置の上書き',
            'copy_map_placements' => '白地図配置座標の複製',
        ];
    }
}
