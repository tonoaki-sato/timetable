<?php

namespace App\Http\Requests;

use App\Models\EditionSection;
use App\Rules\NoHtmlTags;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWalkInStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', EditionSection::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $affiliation = $this->input('affiliation');
        $notes = $this->input('notes');

        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'kana' => is_string($this->input('kana')) ? trim($this->input('kana')) : $this->input('kana'),
            'affiliation' => (is_string($affiliation) && trim($affiliation) === '') ? null : (is_string($affiliation) ? trim($affiliation) : $affiliation),
            'notes' => (is_string($notes) && trim($notes) === '') ? null : (is_string($notes) ? trim($notes) : $notes),
            'badge_distributed' => $this->boolean('badge_distributed'),
            'happi_distributed' => $this->boolean('happi_distributed'),
            'materials_distributed' => $this->boolean('materials_distributed'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $editionId = (int) $this->input('festival_edition_id');

        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'target_date' => ['required', 'date'],
            'edition_section_id' => [
                'required',
                'integer',
                Rule::exists('edition_sections', 'id')->where('festival_edition_id', $editionId),
            ],
            'name' => ['required', 'string', 'max:100', new NoHtmlTags],
            'kana' => ['required', 'string', 'max:100', new NoHtmlTags],
            'affiliation' => ['nullable', 'string', 'max:100'],
            'badge_distributed' => ['boolean'],
            'happi_distributed' => ['boolean'],
            'materials_distributed' => ['boolean'],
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
            'edition_section_id' => '配置先班',
            'name' => '氏名',
            'kana' => 'フリガナ',
            'affiliation' => '所属',
            'badge_distributed' => '名札配布',
            'happi_distributed' => '陣羽織配布',
            'materials_distributed' => '資料配布',
            'notes' => '受付メモ',
        ];
    }
}
