<?php

namespace App\Enums;

enum EquipmentCategory: string
{
    case GozaTarpTent = 'goza_tarp_tent';
    case GozaScreen = 'goza_screen';
    case GozaWeight = 'goza_weight';
    case GozaTable = 'goza_table';
    case GozaChair = 'goza_chair';
    case PipeTent = 'pipe_tent';
    case PipeScreen = 'pipe_screen';
    case Hygiene = 'hygiene';
    case Safety = 'safety';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::GozaTarpTent => 'ござ市: タープテント',
            self::GozaScreen => 'ござ市: タープテント用三方幕',
            self::GozaWeight => 'ござ市: ウエイト',
            self::GozaTable => 'ござ市: 机（テーブル）',
            self::GozaChair => 'ござ市: 椅子',
            self::PipeTent => '全体用: パイプテント（※ござ市貸出対象外）',
            self::PipeScreen => '全体用: パイプテント用横幕・三方幕（※ござ市貸出対象外）',
            self::Hygiene => '衛生・給水設備',
            self::Safety => '安全・誘導・消火器',
            self::Other => 'その他資機材',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::GozaTarpTent => 'タープテント',
            self::GozaScreen => 'タープ用三方幕',
            self::GozaWeight => 'ござ市ウエイト',
            self::GozaTable => '机',
            self::GozaChair => '椅子',
            self::PipeTent => 'パイプテント',
            self::PipeScreen => 'パイプ用横幕',
            self::Hygiene => '衛生・給水',
            self::Safety => '安全・消火',
            self::Other => 'その他',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::GozaTarpTent, self::GozaScreen, self::GozaWeight, self::GozaTable, self::GozaChair => 'bg-orange-50 text-orange-800 border-orange-200',
            self::PipeTent, self::PipeScreen => 'bg-slate-100 text-slate-600 border-slate-300',
            self::Hygiene => 'bg-sky-50 text-sky-800 border-sky-200',
            self::Safety => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Other => 'bg-slate-50 text-slate-700 border-slate-200',
        };
    }

    /**
     * ござ市出店者への貸出マスター（goza_rental_items）に登録可能な分類か判定
     * ※パイプテントおよびパイプテント用三方幕は完全除外
     */
    public function isAllowedForGozaRental(): bool
    {
        return ! in_array($this, [self::PipeTent, self::PipeScreen], true);
    }

    /**
     * @return array<int, string>
     */
    public static function gozaDisallowedValues(): array
    {
        return [
            self::PipeTent->value,
            self::PipeScreen->value,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
