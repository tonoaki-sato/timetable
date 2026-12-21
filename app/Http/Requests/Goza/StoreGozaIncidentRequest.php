<?php

namespace App\Http\Requests\Goza;

use App\Enums\Goza\GozaIncidentCategory;
use App\Enums\Goza\GozaIncidentSeverity;
use App\Models\GozaIncident;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGozaIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', GozaIncident::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('goza_application_id') === '') {
            $this->merge(['goza_application_id' => null]);
        }
        if ($this->input('occurred_at') === '') {
            $this->merge(['occurred_at' => null]);
        }
        if ($this->input('incident_day') === '') {
            $this->merge(['incident_day' => null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['nullable', 'integer', 'exists:festival_editions,id'],
            'incident_day' => ['nullable', 'integer', Rule::in([1, 2])],
            'goza_application_id' => ['nullable', 'integer', 'exists:goza_applications,id'],
            'category' => ['required', Rule::enum(GozaIncidentCategory::class)],
            'severity' => ['required', Rule::enum(GozaIncidentSeverity::class)],
            'description' => ['required', 'string', 'max:2000'],
            'occurred_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'incident_day' => '発生日区分',
            'goza_application_id' => '対象出店者・申込',
            'category' => '事象分類',
            'severity' => '重要度',
            'description' => '発生状況・対応内容',
            'occurred_at' => '発生日時',
        ];
    }
}
