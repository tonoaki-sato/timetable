<?php

namespace App\Http\Requests;

use App\Enums\Goza\FestivalEditionStatus;
use App\Models\FestivalEdition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFestivalEditionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $edition = $this->route('festival_edition');

        return $edition instanceof FestivalEdition
            ? ($this->user()?->can('update', $edition) ?? false)
            : ($this->user()?->can('update', FestivalEdition::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $edition = $this->route('festival_edition');
        $editionId = $edition instanceof FestivalEdition ? $edition->id : null;

        return [
            'year' => ['required', 'integer', 'min:2000', 'max:2100', Rule::unique('festival_editions', 'year')->ignore($editionId)],
            'edition_number' => ['nullable', 'integer', 'min:1', 'max:999'],
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(FestivalEditionStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'year' => '開催年',
            'edition_number' => '開催回次',
            'name' => '開催回名称',
            'status' => 'ステータス',
            'notes' => '開催回メモ',
        ];
    }
}
