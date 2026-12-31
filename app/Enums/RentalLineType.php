<?php

namespace App\Enums;

enum RentalLineType: string
{
    case Equipment = 'equipment';
    case Expense = 'expense';
    case Overhead = 'overhead';
    case Discount = 'discount';

    public function label(): string
    {
        return match ($this) {
            self::Equipment => '資機材',
            self::Expense => '労務費等',
            self::Overhead => '定率経費',
            self::Discount => '値引き・調整',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Equipment => '⛺',
            self::Expense => '🚚',
            self::Overhead => '📊',
            self::Discount => '🏷️',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Equipment => 'bg-sky-50 text-sky-800 border-sky-200',
            self::Expense => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Overhead => 'bg-violet-50 text-violet-800 border-violet-200',
            self::Discount => 'bg-rose-50 text-rose-800 border-rose-200',
        };
    }

    public function isEquipment(): bool
    {
        return $this === self::Equipment;
    }

    public function isExpense(): bool
    {
        return $this === self::Expense;
    }

    public function isOverhead(): bool
    {
        return $this === self::Overhead;
    }

    public function isDiscount(): bool
    {
        return $this === self::Discount;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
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
