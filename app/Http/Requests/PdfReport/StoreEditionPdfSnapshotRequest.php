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

class StoreEditionPdfSnapshotRequest extends FormRequest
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
            'report_key' => ['required', 'string', Rule::in(PdfReportKey::values())],
            'target_id' => ['nullable', 'integer', 'min:1'],
            'version_label' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'include_sensitive' => ['nullable', 'boolean'],
            'staff_scope' => ['nullable', 'string', Rule::in(['edition', 'all'])],
            'target_date' => ['nullable', 'date'],
            'time_slot_mode' => ['nullable', 'string', Rule::in(['grouped', 'expanded'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $key = PdfReportKey::tryFrom((string) $this->input('report_key'));
            if ($key === null || ! $key->requiresTarget()) {
                return;
            }

            $editionId = (int) $this->input('festival_edition_id');
            $targetId = $this->filled('target_id') ? (int) $this->input('target_id') : null;

            if ($targetId === null || $targetId <= 0) {
                $validator->errors()->add('target_id', '対象レコード（運行日または図面）を選択してください。');

                return;
            }

            $exists = match ($key) {
                PdfReportKey::TimetableMatrix => Timetable::where('id', $targetId)->where('festival_edition_id', $editionId)->exists(),
                PdfReportKey::SiteMap => SiteMap::where('id', $targetId)->where('festival_edition_id', $editionId)->exists(),
                PdfReportKey::VisitorMap => VisitorMap::where('id', $targetId)->where('festival_edition_id', $editionId)->exists(),
                default => true,
            };

            if (! $exists) {
                $validator->errors()->add('target_id', '指定された対象レコードはこの開催回次に属していません。');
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
            'report_key' => '帳票種別',
            'target_id' => '対象レコード',
            'version_label' => '版名',
            'notes' => 'メモ',
            'include_sensitive' => '機微情報を含める',
            'staff_scope' => 'スタッフ対象範囲',
            'target_date' => '対象日付',
            'time_slot_mode' => '時間帯表示モード',
        ];
    }
}
