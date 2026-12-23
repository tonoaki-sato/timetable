<?php

namespace App\Http\Requests\PdfReport;

use App\Enums\PdfReportKey;
use App\Models\EditionPdfSnapshot;
use App\Models\SiteMap;
use App\Models\Timetable;
use App\Models\VisitorMap;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BulkStoreEditionPdfSnapshotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', EditionPdfSnapshot::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
            'version_label' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'include_sensitive' => ['nullable', 'boolean'],
            'staff_scope' => ['nullable', 'string', Rule::in(['edition', 'all'])],
            'target_date' => ['nullable', 'date'],
            'time_slot_mode' => ['nullable', 'string', Rule::in(['grouped', 'expanded'])],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.report_key' => ['required', 'string', Rule::in(PdfReportKey::values())],
            'items.*.target_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $editionId = (int) $this->input('festival_edition_id');
            $items = (array) $this->input('items', []);

            foreach ($items as $idx => $item) {
                $key = PdfReportKey::tryFrom((string) ($item['report_key'] ?? ''));
                if ($key === null || ! $key->requiresTarget()) {
                    continue;
                }

                $targetId = isset($item['target_id']) && is_numeric($item['target_id']) ? (int) $item['target_id'] : null;
                if ($targetId === null || $targetId <= 0) {
                    $validator->errors()->add("items.{$idx}.target_id", "{$key->label()} の対象レコード指定が必要です。");

                    continue;
                }

                $exists = match ($key) {
                    PdfReportKey::TimetableMatrix => Timetable::where('id', $targetId)->where('festival_edition_id', $editionId)->exists(),
                    PdfReportKey::SiteMap => SiteMap::where('id', $targetId)->where('festival_edition_id', $editionId)->exists(),
                    PdfReportKey::VisitorMap => VisitorMap::where('id', $targetId)->where('festival_edition_id', $editionId)->exists(),
                    default => true,
                };

                if (! $exists) {
                    $validator->errors()->add("items.{$idx}.target_id", "{$key->label()} の対象レコードがこの開催回次に属していません。");
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'festival_edition_id' => '開催回次',
            'version_label' => '版名',
            'notes' => 'メモ',
            'items' => '対象帳票',
            'items.*.report_key' => '帳票種別',
            'items.*.target_id' => '対象レコード',
        ];
    }
}
