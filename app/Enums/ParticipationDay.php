<?php

namespace App\Enums;

/**
 * ブース・設備マスターの参加日程（開催年次内の1日目／2日目／両日）
 */
enum ParticipationDay: string
{
    case Both = 'both';
    case Day1 = 'day1';
    case Day2 = 'day2';

    public static function default(): self
    {
        return self::Both;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    /**
     * 指定された開催日番号（1=1日目, 2=2日目）に該当するデータベース値の配列を返却
     *
     * @return list<string>
     */
    public static function valuesForDayNumber(int $dayNumber): array
    {
        return match ($dayNumber) {
            1 => [self::Both->value, self::Day1->value],
            2 => [self::Both->value, self::Day2->value],
            default => self::values(),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Both => '両日',
            self::Day1 => '1日目',
            self::Day2 => '2日目',
        };
    }

    public function shortLabel(): string
    {
        return $this->label();
    }

    public function icon(): string
    {
        return match ($this) {
            self::Both => '📅',
            self::Day1 => '1️⃣',
            self::Day2 => '2️⃣',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Both => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::Day1 => 'bg-sky-50 text-sky-700 border-sky-200',
            self::Day2 => 'bg-violet-50 text-violet-700 border-violet-200',
        };
    }

    /**
     * 指定された開催日番号（1=1日目, 2=2日目）にこの参加日程が対象となるか判定
     */
    public function appliesToDayNumber(int $dayNumber): bool
    {
        return match ($this) {
            self::Both => true,
            self::Day1 => $dayNumber === 1,
            self::Day2 => $dayNumber === 2,
        };
    }
}
