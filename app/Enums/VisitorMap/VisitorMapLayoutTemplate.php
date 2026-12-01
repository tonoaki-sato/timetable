<?php

namespace App\Enums\VisitorMap;

enum VisitorMapLayoutTemplate: string
{
    case TwoSideSplit = 'two_side_split';
    case Surround6Col = 'surround_6col';
    case BottomGrid4Col = 'bottom_grid_4col';

    public function label(): string
    {
        return match ($this) {
            self::TwoSideSplit => '両面北南5列（標準）',
            self::Surround6Col => 'マップ囲み6列',
            self::BottomGrid4Col => '上下分割4列',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::TwoSideSplit => '表面（北側・宿場ちゃん）＋裏面（南側・宿場くん）＋各面5列スリムカード構成',
            self::Surround6Col => '地図周囲を6列紹介カードで囲む一覧重視レイアウト',
            self::BottomGrid4Col => '上段ワイド地図＋下段4列カード整列レイアウト',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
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
}
