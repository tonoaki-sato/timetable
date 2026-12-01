<?php

namespace App\Http\Requests\VisitorMap;

use App\Enums\VisitorMap\VisitorMapLayoutTemplate;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Enums\VisitorMap\VisitorMapStatus;
use App\Enums\VisitorMap\VisitorMapThemeStyle;
use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitorMapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', VisitorMap::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'source_timetable_id' => ['nullable', 'integer', 'exists:timetables,id'],
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', 'string', Rule::in(VisitorMapStatus::values())],
            'layout_template' => ['nullable', 'string', Rule::in(VisitorMapLayoutTemplate::values())],
            'paper_size' => ['nullable', 'string', Rule::in(VisitorMapPaperSize::values())],
            'theme_style' => ['nullable', 'string', Rule::in(VisitorMapThemeStyle::values())],
            'theme_bg_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'show_legend' => ['nullable', 'boolean'],
            'footer_note' => ['nullable', 'string', 'max:255'],
            'credit_text' => ['nullable', 'string', 'max:150'],
        ];
    }
}
