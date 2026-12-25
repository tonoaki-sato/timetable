<?php

namespace App\Enums\Vendor;

enum VendorContactMethod: string
{
    case Email = 'email';
    case PhoneOnly = 'phone_only';
    case Fax = 'fax';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'メール可',
            self::PhoneOnly => '電話のみ',
            self::Fax => 'FAX連絡',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Email => 'bg-sky-50 text-sky-800 border-sky-200',
            self::PhoneOnly => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Fax => 'bg-slate-100 text-slate-700 border-slate-200',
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
