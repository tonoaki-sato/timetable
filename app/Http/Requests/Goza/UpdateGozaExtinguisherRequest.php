<?php

namespace App\Http\Requests\Goza;

use App\Models\GozaExtinguisherAllocation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGozaExtinguisherRequest extends FormRequest
{
    public function authorize(): bool
    {
        $allocation = $this->route('gozaExtinguisherAllocation');

        return $this->user()?->can('update', $allocation instanceof GozaExtinguisherAllocation ? $allocation : GozaExtinguisherAllocation::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'notes' => '配置場所・引き渡しメモ',
        ];
    }
}
