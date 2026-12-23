<?php

namespace App\Http\Requests\PdfReport;

use App\Models\EditionPdfSnapshot;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEditionPdfSnapshotRequest extends FormRequest
{
    public function authorize(): bool
    {
        $snapshot = $this->route('snapshot');
        if (! $snapshot instanceof EditionPdfSnapshot) {
            return false;
        }

        $user = $this->user();
        if ($user === null || ! $user->can('update', $snapshot)) {
            return false;
        }

        if ($this->has('is_locked')) {
            $requestedLocked = $this->boolean('is_locked');
            if ($requestedLocked !== $snapshot->is_locked && ! $user->can('lock', $snapshot)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'version_label' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_locked' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'version_label' => '版名',
            'notes' => 'メモ',
            'is_locked' => '確定ロック',
        ];
    }
}
