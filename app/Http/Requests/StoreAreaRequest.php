<?php

namespace App\Http\Requests;

use App\Models\Area;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Area::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $locationId = $this->input('location_id');
        $notes = $this->input('notes');

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'location_id' => ($locationId === '' || $locationId === null) ? null : $locationId,
            'notes' => (is_string($notes) && trim($notes) === '') ? null : $notes,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:areas,name'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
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
