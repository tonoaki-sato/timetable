<?php

namespace App\Http\Requests;

use App\Enums\SectionRequestStatus;
use App\Models\SectionRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSectionRequestStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $sectionRequest = $this->route('sectionRequest');

        return $sectionRequest instanceof SectionRequest
            ? ($this->user()?->can('update', $sectionRequest) ?? false)
            : ($this->user()?->can('update', SectionRequest::class) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(SectionRequestStatus::class)],
        ];
    }
}
