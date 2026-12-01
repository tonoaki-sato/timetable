<?php

namespace App\Http\Requests\VisitorMap;

use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;

class SyncVisitorMapRequest extends FormRequest
{
    public function authorize(): bool
    {
        $map = $this->route('visitorMap');

        return $this->user()?->can('update', $map instanceof VisitorMap ? $map : VisitorMap::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'timetable_id' => ['nullable', 'integer', 'exists:timetables,id'],
            'selected_keys' => ['nullable', 'array'],
            'selected_keys.*' => ['string', 'max:80'],
            'protect_manual_edits' => ['nullable', 'boolean'],
            'sync_facilities' => ['nullable', 'boolean'],
        ];
    }
}
