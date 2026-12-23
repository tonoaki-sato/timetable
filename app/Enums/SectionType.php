<?php

namespace App\Enums;

enum SectionType: string
{
    case FullDay = 'full_day';
    case TimeSlot = 'time_slot';

    /**
     * 日本語表示ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::FullDay => '終日担当',
            self::TimeSlot => '個別時間帯担当',
        };
    }

    /**
     * 短縮バッジラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::FullDay => '終日',
            self::TimeSlot => '個別時間帯',
        };
    }

    /**
     * アイコン絵文字を取得
     */
    public function icon(): string
    {
        return match ($this) {
            self::FullDay => '🗓️',
            self::TimeSlot => '⏱️',
        };
    }

    /**
     * バッジ用 Tailwind CSS クラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::FullDay => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::TimeSlot => 'bg-amber-50 text-amber-700 border-amber-200',
        };
    }

    /**
     * 稼働区分の説明文を取得
     */
    public function description(): string
    {
        return match ($this) {
            self::FullDay => '1日を通して拠点管理・エリア運営・継続巡回を担う班／役割',
            self::TimeSlot => '朝夕の設置・撤去、提灯掲揚・降納、終了後清掃など、限られた個別時間帯で稼働する役割',
        };
    }

    /**
     * レディネスチェックで班長（主担当）指名を必須とするか
     */
    public function requiresLeadForReadiness(): bool
    {
        return $this === self::FullDay;
    }

    /**
     * 共通タスク一括登録モーダルで初期選択状態（ON）にするか
     */
    public function defaultSelectedForCommonTasks(): bool
    {
        return $this === self::FullDay;
    }

    /**
     * 他班の親班（統括班）になれる稼働区分か
     */
    public function canBeParent(): bool
    {
        return $this === self::FullDay;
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
        return array_column(self::cases(), 'value');
    }
}
