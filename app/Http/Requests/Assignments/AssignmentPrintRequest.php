<?php

namespace App\Http\Requests\Assignments;

use App\Models\EditionSection;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AssignmentPrintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', EditionSection::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['nullable', 'integer', 'exists:festival_editions,id'],
            'date' => ['nullable', 'string', 'max:20'],
            'preview' => ['nullable', 'boolean'],
        ];
    }

    public function targetDate(): ?Carbon
    {
        $raw = $this->validated('date');
        if (! is_string($raw) || trim($raw) === '' || $raw === 'all') {
            return null;
        }

        try {
            return Carbon::parse(trim($raw))->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
