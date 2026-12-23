<?php

namespace App\Enums;

enum SectionDispatchStatus: string
{
    case Dispatched = 'dispatched';
    case Returned = 'returned';

    /**
     * 表示用ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::Dispatched => '応援派遣中',
            self::Returned => '本部帰任済',
        };
    }

    /**
     * バッジ表示用Tailwindクラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Dispatched => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Returned => 'bg-slate-100 text-slate-600 border-slate-200',
        };
    }

    /**
     * 選択肢配列を取得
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
     * 許可されるEnum値一覧を取得
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
