<?php

namespace App\Http\Requests;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Models\Area;
use App\Models\GozaApplication;
use App\Models\Timetable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class AbstractBoothFacilityMasterRequest extends FormRequest
{
    abstract protected function ignoreMasterId(): ?int;

    /**
     * 入力値の正規化
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(trim((string) $this->input('code'))),
            ]);
        }

        foreach (['area_id', 'booth_type', 'vendor_id', 'goza_application_id', 'booth_units'] as $nullableKey) {
            if ($this->input($nullableKey) === '') {
                $this->merge([$nullableKey => null]);
            }
        }

        foreach (['name', 'location_description', 'notes'] as $trimKey) {
            if ($this->has($trimKey) && is_string($this->input($trimKey))) {
                $trimmed = trim($this->input($trimKey));
                $this->merge([$trimKey => $trimmed === '' ? null : $trimmed]);
            }
        }

        $rawEquipments = $this->input('equipments');
        if (is_array($rawEquipments)) {
            $filtered = array_values(array_filter(
                $rawEquipments,
                static fn (mixed $row): bool => is_array($row) && ($row['equipment_id'] ?? '') !== '' && $row['equipment_id'] !== null
            ));
            $this->merge(['equipments' => $filtered]);
        }
    }

    /**
     * バリデーションルール
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $timetable = $this->route('timetable');
        $timetableId = $timetable instanceof Timetable ? $timetable->id : null;

        $codeRules = ['required', 'string', 'max:30'];
        if ($timetableId !== null) {
            $unique = Rule::unique('booth_facility_masters', 'code')->where('timetable_id', $timetableId);
            if ($this->ignoreMasterId() !== null) {
                $unique->ignore($this->ignoreMasterId());
            }
            $codeRules[] = $unique;
        }

        return [
            'category' => ['required', Rule::enum(BoothFacilityCategory::class)],
            'code' => $codeRules,
            'area_id' => ['nullable', 'integer', Rule::exists('areas', 'id')],
            'name' => ['nullable', 'string', 'max:255'],
            'booth_type' => ['nullable', Rule::enum(BoothType::class)],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'goza_application_id' => ['nullable', 'integer', 'exists:goza_applications,id'],
            'booth_units' => ['nullable', 'numeric', 'min:0.5', 'max:10'],
            'location_description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'equipments' => ['nullable', 'array'],
            'equipments.*.equipment_id' => ['required', 'integer', 'distinct', 'exists:equipments,id'],
            'equipments.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'equipments.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * 業務整合性の追加検証
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $category = BoothFacilityCategory::tryFrom((string) $this->input('category'));
            $boothType = $this->input('booth_type');
            if ($category?->isFacility() && $boothType !== null && $boothType !== BoothType::FreeArea->value) {
                $validator->errors()->add('booth_type', '設備区分では「フリーエリア」以外のブース形態は指定できません。');
            }

            $areaId = $this->input('area_id');
            if ($areaId !== null) {
                $area = Area::find((int) $areaId);
                $existingMaster = $this->route('boothFacilityMaster');
                $isKeepingOwnArea = $existingMaster !== null && (int) $existingMaster->area_id === (int) $areaId;

                if ($area === null || (! $area->is_active && ! $isKeepingOwnArea)) {
                    $validator->errors()->add('area_id', '無効化されたエリアは新規選択できません。');
                }
            }

            $gozaAppId = $this->input('goza_application_id');
            if ($gozaAppId !== null) {
                if ($category?->isFacility()) {
                    $validator->errors()->add('goza_application_id', '設備区分にござ市申込は割り当てできません。');

                    return;
                }

                $app = GozaApplication::find((int) $gozaAppId);
                if ($app === null || $app->status !== GozaApplicationStatus::Approved->value) {
                    $validator->errors()->add('goza_application_id', '承認済みのござ市申込のみ割り当てできます。');

                    return;
                }

                $timetable = $this->route('timetable');
                if (
                    $timetable instanceof Timetable
                    && $timetable->festival_edition_id !== null
                    && (int) $app->festival_edition_id !== (int) $timetable->festival_edition_id
                ) {
                    $validator->errors()->add('goza_application_id', '対象運行日と異なる開催回次のござ市申込は割り当てできません。');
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
            'category' => '区分',
            'code' => '識別コード',
            'area_id' => '所属エリア',
            'name' => '名称・表示名',
            'booth_type' => 'ブース形態',
            'vendor_id' => '出展・出店者',
            'goza_application_id' => 'ござ市申込',
            'booth_units' => '占有区画数',
            'location_description' => '近接店舗・設置場所の目安',
            'notes' => '内容・特記事項',
            'equipments' => '使用資機材',
            'equipments.*.equipment_id' => '使用資機材',
            'equipments.*.quantity' => '使用数量',
            'equipments.*.notes' => '資機材メモ',
        ];
    }
}
