<?php

namespace App\Http\Requests\Goza;

use App\Models\GozaExtinguisherAllocation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGozaExtinguisherDistributionRequest extends FormRequest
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
            'action' => ['required', 'string', Rule::in(['distribute', 'collect', 'reset'])],
        ];
    }
}
