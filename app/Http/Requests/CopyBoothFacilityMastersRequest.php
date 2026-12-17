<?php

namespace App\Http\Requests;

use App\Models\BoothFacilityMaster;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CopyBoothFacilityMastersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BoothFacilityMaster::class) ?? false;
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
        return [
            'target_festival_edition_id' => [
                'required',
                'integer',
                Rule::exists('festival_editions', 'id'),
            ],
            'source_festival_edition_id' => [
                'required',
                'integer',
                Rule::exists('festival_editions', 'id'),
                'different:target_festival_edition_id',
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
            'target_festival_edition_id' => '複製先の開催回次',
            'source_festival_edition_id' => '複製元の開催回次',
            'overwrite' => '既存マスターの上書き',
            'copy_map_placements' => '会場図面配置座標の複製',
        ];
    }
}
