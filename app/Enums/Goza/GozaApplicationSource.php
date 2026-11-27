<?php

namespace App\Enums\Goza;

enum GozaApplicationSource: string
{
    case ExternalWeb = 'external_web';
    case ExternalManual = 'external_manual';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::ExternalWeb => '外部Web申込（CSV）',
            self::ExternalManual => '外部フォーム手動分（CSV）',
            self::Manual => '本システム手動登録（紙/FAX/メール）',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::ExternalWeb => '外部Web',
            self::ExternalManual => '外部手動',
            self::Manual => '手動登録',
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
