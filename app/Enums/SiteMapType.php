<?php

namespace App\Enums;

enum SiteMapType: string
{
    case BoothFacility = 'booth_facility';
    case Cone = 'cone';
    case LogisticsRoute = 'logistics_route';

    /**
     * 日本語ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::BoothFacility => 'ブース・設備配置図',
            self::Cone => 'カラーコーン配置図',
            self::LogisticsRoute => '搬入・搬出経路図',
        };
    }

    /**
     * 短縮ラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::BoothFacility => 'ブース・設備',
            self::Cone => 'カラーコーン',
            self::LogisticsRoute => '搬入・搬出経路',
        };
    }

    /**
     * 絵文字アイコンを取得
     */
    public function icon(): string
    {
        return match ($this) {
            self::BoothFacility => '🎪',
            self::Cone => '🔺',
            self::LogisticsRoute => '🚚',
        };
    }

    /**
     * 用途説明文を取得
     */
    public function description(): string
    {
        return match ($this) {
            self::BoothFacility => '出店ブース・キッチンカー・本陣・給水・トイレ・ごみ集積場等の会場配置図',
            self::Cone => 'カラーコーン・ウェイト・コーンバー・バリケードの安全規制配置図（年次必要数と自動連動）',
            self::LogisticsRoute => '資機材の移動順（①②③）・移動タイミング・搬入搬出経路と積載機材の計画図',
        };
    }

    /**
     * Tailwind CSS バッジクラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::BoothFacility => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::Cone => 'bg-amber-50 text-amber-800 border-amber-200',
            self::LogisticsRoute => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        };
    }

    /**
     * セレクトボックス用オプション配列を取得
     *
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
     * 全値配列を取得
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
