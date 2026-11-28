<?php

namespace App\Enums;

enum WorkspaceMode: string
{
    case Planning = 'planning';
    case Operations = 'operations';

    /**
     * 日本語ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::Planning => '準備モード',
            self::Operations => '当日モード',
        };
    }

    /**
     * 短縮ラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Planning => '準備',
            self::Operations => '当日',
        };
    }

    /**
     * アイコンを取得
     */
    public function icon(): string
    {
        return match ($this) {
            self::Planning => '📋',
            self::Operations => '🟢',
        };
    }

    /**
     * Tailwind バッジクラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Planning => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::Operations => 'bg-emerald-50 text-emerald-700 border-emerald-200',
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
