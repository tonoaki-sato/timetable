<?php

namespace App\Enums;

enum LogisticsOperatorType: string
{
    case Committee = 'committee';
    case EventCompany = 'event_company';
    case Joint = 'joint';

    /**
     * 日本語ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::Committee => '委員会スタッフ',
            self::EventCompany => 'イベント会社',
            self::Joint => '委員会・業者共同',
        };
    }

    /**
     * 略称ラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Committee => '委員会',
            self::EventCompany => 'イベント会社',
            self::Joint => '共同',
        };
    }

    /**
     * アイコン文字を取得
     */
    public function icon(): string
    {
        return match ($this) {
            self::Committee => '👥',
            self::EventCompany => '🏢',
            self::Joint => '🤝',
        };
    }

    /**
     * バッジのCSSクラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Committee => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::EventCompany => 'bg-sky-50 text-sky-800 border-sky-200',
            self::Joint => 'bg-amber-50 text-amber-800 border-amber-200',
        };
    }

    /**
     * セレクトボックス等の選択肢一覧を取得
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
