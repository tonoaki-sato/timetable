<?php

namespace App\Enums\Goza;

enum GozaNotificationStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Called = 'called';

    public function label(): string
    {
        return match ($this) {
            self::Pending => '未通知',
            self::Sent => 'メール通知済',
            self::Called => '電話連絡済',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Sent => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::Called => 'bg-sky-50 text-sky-800 border-sky-200',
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
