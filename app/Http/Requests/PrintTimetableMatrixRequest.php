<?php

namespace App\Http\Requests;

use App\Models\Timetable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrintTimetableMatrixRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $timetable = $this->route('timetable');

        return $timetable instanceof Timetable
            && ($this->user()?->can('view', $timetable) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'preview' => ['nullable', 'boolean'],
            'section_ids' => ['nullable'],
            'time_slot_mode' => ['nullable', 'string', Rule::in(['grouped', 'expanded'])],
            'show_all_sections' => ['nullable', 'boolean'],
        ];
    }

    /**
     * 個別時間帯の表示モードを取得（'grouped' | 'expanded'）
     */
    public function timeSlotMode(): string
    {
        return $this->string('time_slot_mode')->value() === 'expanded' ? 'expanded' : 'grouped';
    }

    /**
     * 全有効班を表示するかどうか
     */
    public function showAllSections(): bool
    {
        return $this->boolean('show_all_sections');
    }

    /**
     * 絞り込み対象の担当班マスターID配列を取得（未指定時は null）
     *
     * @return array<int, int>|null
     */
    public function sectionIds(): ?array
    {
        if (! $this->filled('section_ids')) {
            return null;
        }

        $input = $this->input('section_ids');
        $rawIds = is_array($input) ? $input : explode(',', (string) $input);

        return array_values(array_filter(
            array_map('intval', $rawIds),
            static fn (int $id): bool => $id > 0
        ));
    }
}
