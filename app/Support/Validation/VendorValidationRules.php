<?php

namespace App\Support\Validation;

use App\Enums\Goza\GozaMemberType;
use App\Enums\Vendor\VendorContactMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class VendorValidationRules
{
    /**
     * 出展・出店者の共通バリデーションルールを取得
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public static function rules(bool $includeWatchlist = true): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'name_kana' => ['nullable', 'string', 'max:255'],
            'member_type' => ['sometimes', 'required', Rule::enum(GozaMemberType::class)],
            'is_roadside' => ['sometimes', 'boolean'],
            'roadside_landmark' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email:filter', 'max:255'],
            'contact_method' => ['sometimes', 'required', Rule::enum(VendorContactMethod::class)],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($includeWatchlist) {
            $rules['is_watchlisted'] = ['sometimes', 'boolean'];
        }

        return $rules;
    }

    /**
     * 属性名の日本語化配列を取得
     *
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'name' => '出展・出店者名・屋号',
            'name_kana' => 'よみ（カナ）',
            'member_type' => '会員区分',
            'is_roadside' => '沿道店舗フラグ',
            'roadside_landmark' => '沿道位置目安',
            'contact_person' => '窓口担当者名',
            'contact' => '連絡先（電話）',
            'email' => 'メールアドレス',
            'contact_method' => '優先連絡手段',
            'address' => '住所',
            'is_watchlisted' => '要注意・出禁フラグ',
            'notes' => '特記事項・備考',
        ];
    }
}
