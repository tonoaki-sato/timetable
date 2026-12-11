<?php

namespace App\Support\Validation;

use App\Enums\EquipmentType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EquipmentValidationRules
{
    /**
     * 資機材マスターの共通バリデーションルールを取得
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public static function rules(?int $ignoreEquipmentId = null, ?string $type = null): array
    {
        $uniqueCodeRule = Rule::unique('equipments', 'code');
        if ($ignoreEquipmentId !== null) {
            $uniqueCodeRule->ignore($ignoreEquipmentId);
        }

        $isCommittee = $type === EquipmentType::Committee->value;
        $isPersonal = $type === EquipmentType::Personal->value;

        return [
            'code' => ['nullable', 'string', 'max:40', $uniqueCodeRule],
            'name' => ['required', 'string', 'max:255'],
            'specification' => ['nullable', 'string', 'max:100'],
            'type' => ['required', Rule::enum(EquipmentType::class)],
            'unit' => ['required', 'string', 'max:20'],
            'storage_location_id' => [
                Rule::requiredIf($isCommittee),
                'nullable',
                'integer',
                'exists:locations,id',
            ],
            'owner_staff_id' => [
                Rule::requiredIf($isPersonal),
                'nullable',
                'integer',
                'exists:staff,id',
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'rental_unit_price' => ['nullable', 'integer', 'min:0', 'max:99999999'],
            'rental_price_revised_at' => ['nullable', 'date'],
            'rental_price_revision_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * フォーム入力値を種別に応じて正規化
     *
     * @return array<string, mixed>
     */
    public static function normalizeInput(Request $request): array
    {
        $merged = [];

        $rawCode = $request->input('code');
        if (is_string($rawCode)) {
            $trimmedCode = trim($rawCode);
            $merged['code'] = $trimmedCode === '' ? null : $trimmedCode;
        }

        $rawSpecification = $request->input('specification');
        if (is_string($rawSpecification)) {
            $trimmedSpecification = trim($rawSpecification);
            $merged['specification'] = $trimmedSpecification === '' ? null : $trimmedSpecification;
        }

        $type = (string) $request->input('type');

        if ($type === EquipmentType::Rental->value) {
            $merged['storage_location_id'] = null;
            $merged['owner_staff_id'] = null;

            $rawPrice = $request->input('rental_unit_price');
            $merged['rental_unit_price'] = ($rawPrice === '' || $rawPrice === null) ? null : $rawPrice;

            $rawRevisedAt = $request->input('rental_price_revised_at');
            $merged['rental_price_revised_at'] = is_string($rawRevisedAt) && trim($rawRevisedAt) !== ''
                ? trim($rawRevisedAt)
                : null;

            $rawNote = $request->input('rental_price_revision_note');
            $merged['rental_price_revision_note'] = is_string($rawNote) && trim($rawNote) !== ''
                ? trim($rawNote)
                : null;
        } else {
            if ($request->input('storage_location_id') === '') {
                $merged['storage_location_id'] = null;
            }

            if ($type === EquipmentType::Committee->value) {
                $merged['owner_staff_id'] = null;
            } elseif ($request->input('owner_staff_id') === '') {
                $merged['owner_staff_id'] = null;
            }

            $merged['rental_unit_price'] = null;
            $merged['rental_price_revised_at'] = null;
            $merged['rental_price_revision_note'] = null;
        }

        return $merged;
    }

    /**
     * 属性名の日本語化配列を取得
     *
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'code' => '資材管理コード',
            'name' => '備品名',
            'specification' => '規格・寸法',
            'type' => '区分',
            'unit' => '単位',
            'storage_location_id' => '保管場所',
            'owner_staff_id' => '所有者（スタッフ）',
            'description' => '備考',
            'rental_unit_price' => '現行レンタル参考単価（税抜）',
            'rental_price_revised_at' => '単価改定日',
            'rental_price_revision_note' => '単価改定メモ',
        ];
    }
}
