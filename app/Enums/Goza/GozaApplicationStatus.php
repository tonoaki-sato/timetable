<?php

namespace App\Enums\Goza;

enum GozaApplicationStatus: string
{
    case Received = 'received';
    case Reviewing = 'reviewing';
    case Approved = 'approved';
    case Waitlisted = 'waitlisted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case TestExcluded = 'test_excluded';

    public function label(): string
    {
        return match ($this) {
            self::Received => '受付済',
            self::Reviewing => '審査中',
            self::Approved => '出店決定',
            self::Waitlisted => '繰上候補',
            self::Rejected => '落選',
            self::Cancelled => 'キャンセル',
            self::TestExcluded => 'テスト除外',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Received => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Reviewing => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Approved => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::Waitlisted => 'bg-sky-50 text-sky-800 border-sky-200',
            self::Rejected => 'bg-red-50 text-red-800 border-red-200',
            self::Cancelled => 'bg-zinc-100 text-zinc-600 border-zinc-300',
            self::TestExcluded => 'bg-purple-50 text-purple-700 border-purple-200',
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
