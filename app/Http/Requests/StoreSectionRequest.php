<?php

namespace App\Http\Requests;

use App\Enums\SectionType;
use App\Models\Section;
use App\Presenters\SectionPresenter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Section::class) ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $sectionType = $this->input('section_type');
        $icon = $this->input('icon');
        $description = $this->input('description');
        $parentSectionId = $this->input('parent_section_id');

        $this->merge([
            'parent_section_id' => ($parentSectionId === '' || $parentSectionId === null) ? null : (int) $parentSectionId,
            'name' => is_string($name) ? trim($name) : $name,
            'section_type' => (is_string($sectionType) && trim($sectionType) !== '') ? trim($sectionType) : SectionType::FullDay->value,
            'is_headquarters' => $this->boolean('is_headquarters'),
            'icon' => (is_string($icon) && trim($icon) === '') ? null : (is_string($icon) ? trim($icon) : $icon),
            'description' => (is_string($description) && trim($description) === '') ? null : $description,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'parent_section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'name' => ['required', 'string', 'max:100', 'unique:sections,name'],
            'section_type' => ['required', 'string', Rule::in(SectionType::values())],
            'is_headquarters' => ['sometimes', 'boolean'],
            'color' => ['required', 'string', Rule::in(array_keys(SectionPresenter::COLOR_OPTIONS))],
            'icon' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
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
