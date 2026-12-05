<?php

namespace App\Enums;

enum ScheduleCategory: string
{
    case Permit = 'permit';
    case Operation = 'operation';
    case Goza = 'goza';
    case Newspaper = 'newspaper';
    case Event = 'event';
    case KidsVillage = 'kids_village';
    case Committee = 'committee';

    /**
     * 日本語ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::Permit => '行政',
            self::Operation => '運行',
            self::Goza => 'ござ市',
            self::Newspaper => '新聞',
            self::Event => 'イベント',
            self::KidsVillage => 'キッズ村',
            self::Committee => '定例会議',
        };
    }

    /**
     * 絵文字アイコンを取得
     */
    public function icon(): string
    {
        return match ($this) {
            self::Permit => '📑',
            self::Operation => '🎪',
            self::Goza => '⛺',
            self::Newspaper => '📰',
            self::Event => '🎉',
            self::KidsVillage => '🎈',
            self::Committee => '🤝',
        };
    }

    /**
     * バッジ用CSSクラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Permit => 'bg-amber-50 text-amber-700 border-amber-200',
            self::Operation => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Goza => 'bg-orange-50 text-orange-700 border-orange-200',
            self::Newspaper => 'bg-cyan-50 text-cyan-700 border-cyan-200',
            self::Event => 'bg-violet-50 text-violet-700 border-violet-200',
            self::KidsVillage => 'bg-pink-50 text-pink-700 border-pink-200',
            self::Committee => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        };
    }

    /**
     * カレンダー表示用ホバーCSSクラスを取得
     */
    public function hoverClasses(): string
    {
        return match ($this) {
            self::Permit => 'hover:bg-amber-100',
            self::Operation => 'hover:bg-emerald-100',
            self::Goza => 'hover:bg-orange-100',
            self::Newspaper => 'hover:bg-cyan-100',
            self::Event => 'hover:bg-violet-100',
            self::KidsVillage => 'hover:bg-pink-100',
            self::Committee => 'hover:bg-indigo-100',
        };
    }

    /**
     * 選択肢配列（value => label）を取得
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
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
