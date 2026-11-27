<?php

namespace App\Http\Requests\Goza;

use App\Models\GozaExtinguisherAllocation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PairGozaExtinguisherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', GozaExtinguisherAllocation::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_item_id' => ['required', 'integer', 'exists:layout_items,id'],
            'second_item_id' => ['required', 'integer', 'different:first_item_id', 'exists:layout_items,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'first_item_id' => 'ブース1',
            'second_item_id' => 'ブース2',
            'notes' => '配置場所メモ',
        ];
    }
}
