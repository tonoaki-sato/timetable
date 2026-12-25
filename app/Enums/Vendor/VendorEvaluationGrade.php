<?php

namespace App\Enums\Vendor;

enum VendorEvaluationGrade: string
{
    case Good = 'good';
    case Normal = 'normal';
    case Caution = 'caution';

    public function label(): string
    {
        return match ($this) {
            self::Good => '○ 良好・問題なし',
            self::Normal => '● 普通・軽微留意',
            self::Caution => '★ 要注意・次回慎重判断',
        };
    }

    public function symbol(): string
    {
        return match ($this) {
            self::Good => '○',
            self::Normal => '●',
            self::Caution => '★',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Good => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::Normal => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Caution => 'bg-red-50 text-red-800 border-red-200',
        };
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
