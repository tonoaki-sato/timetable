<?php

namespace App\Http\Requests;

use App\Enums\SectionType;
use App\Models\Section;
use App\Presenters\SectionPresenter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $section = $this->route('section');

        return $section instanceof Section
            ? ($this->user()?->can('update', $section) ?? false)
            : ($this->user()?->can('update', Section::class) ?? false);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('parent_section_id')) {
            $parentSectionId = $this->input('parent_section_id');
            $merge['parent_section_id'] = ($parentSectionId === '' || $parentSectionId === null) ? null : (int) $parentSectionId;
        }

        if ($this->has('name') && is_string($this->input('name'))) {
            $merge['name'] = trim($this->input('name'));
        }

        if ($this->has('section_type') && is_string($this->input('section_type'))) {
            $merge['section_type'] = trim($this->input('section_type'));
        }

        if ($this->has('icon')) {
            $icon = $this->input('icon');
            $merge['icon'] = (is_string($icon) && trim($icon) === '') ? null : (is_string($icon) ? trim($icon) : $icon);
        }

        if ($this->has('description')) {
            $description = $this->input('description');
            $merge['description'] = (is_string($description) && trim($description) === '') ? null : $description;
        }

        if ($this->has('is_active')) {
            $merge['is_active'] = $this->boolean('is_active');
        }

        if ($this->has('is_headquarters')) {
            $merge['is_headquarters'] = $this->boolean('is_headquarters');
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $section = $this->route('section');
        $sectionId = $section instanceof Section ? $section->id : $section;

        return [
            'parent_section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'name' => ['required', 'string', 'max:100', Rule::unique('sections', 'name')->ignore($sectionId)],
            'section_type' => ['sometimes', 'required', 'string', Rule::in(SectionType::values())],
            'is_headquarters' => ['sometimes', 'boolean'],
            'color' => ['required', 'string', Rule::in(array_keys(SectionPresenter::COLOR_OPTIONS))],
            'icon' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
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
            'parent_section_id' => '統括親班',
            'name' => '班名',
            'section_type' => '稼働区分',
            'is_headquarters' => '本部（応援派遣元）設定',
            'color' => 'テーマカラー',
            'icon' => 'アイコン',
            'description' => '標準役割概要',
            'is_active' => '有効フラグ',
        ];
    }
}
