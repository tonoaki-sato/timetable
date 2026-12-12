<?php

namespace App\Http\Requests;

use App\Models\Area;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $area = $this->route('area');

        return $area instanceof Area
            ? ($this->user()?->can('update', $area) ?? false)
            : ($this->user()?->can('update', Area::class) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('name') && is_string($this->input('name'))) {
            $merge['name'] = trim($this->input('name'));
        }

        if ($this->has('location_id')) {
            $locationId = $this->input('location_id');
            $merge['location_id'] = ($locationId === '' || $locationId === null) ? null : $locationId;
        }

        if ($this->has('notes')) {
            $notes = $this->input('notes');
            $merge['notes'] = (is_string($notes) && trim($notes) === '') ? null : $notes;
        }

        if ($this->has('is_active')) {
            $merge['is_active'] = $this->boolean('is_active');
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $area = $this->route('area');
        $areaId = $area instanceof Area ? $area->id : $area;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('areas', 'name')->ignore($areaId)],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'エリア名',
            'location_id' => '関連拠点',
            'notes' => '備考・特記事項',
            'is_active' => '有効フラグ',
        ];
    }
}
