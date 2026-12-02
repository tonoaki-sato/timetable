<?php

namespace App\Enums;

enum LogisticsOperationType: string
{
    case StorageOut = 'storage_out';
    case VendorReceive = 'vendor_receive';
    case Move = 'move';
    case NightStorage = 'night_storage';
    case ReturnStorage = 'return_storage';
    case VendorPickup = 'vendor_pickup';
    case VendorFull = 'vendor_full';
    case Other = 'other';

    /**
     * 日本語ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::StorageOut => '倉庫出し',
            self::VendorReceive => '業者受取・検品',
            self::Move => '移動・会場展開',
            self::NightStorage => '撤去・夜間保管',
            self::ReturnStorage => '撤収・倉庫格納',
            self::VendorPickup => '業者回収・引渡',
            self::VendorFull => '業者搬入設営・解体',
            self::Other => 'その他作業',
        };
    }

    /**
     * 略称ラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::StorageOut => '倉庫出し',
            self::VendorReceive => '業者受取',
            self::Move => '移動・展開',
            self::NightStorage => '夜間保管',
            self::ReturnStorage => '倉庫格納',
            self::VendorPickup => '業者回収',
            self::VendorFull => '業者一任',
            self::Other => 'その他',
        };
    }

    /**
     * アイコン文字を取得
     */
    public function icon(): string
    {
        return match ($this) {
            self::StorageOut => '📦',
            self::VendorReceive => '🤝',
            self::Move => '🚚',
            self::NightStorage => '🌙',
            self::ReturnStorage => '🔒',
            self::VendorPickup => '🚛',
            self::VendorFull => '🏢',
            self::Other => '📝',
        };
    }

    /**
     * ガントブロック用の配色CSSクラスを取得
     */
    public function ganttBadgeClass(): string
    {
        return match ($this) {
            self::StorageOut => 'bg-sky-50 border-sky-300 text-sky-900',
            self::VendorReceive => 'bg-purple-50 border-purple-300 text-purple-900',
            self::Move => 'bg-indigo-50 border-indigo-300 text-indigo-900',
            self::NightStorage => 'bg-amber-50 border-amber-300 text-amber-900',
            self::ReturnStorage => 'bg-teal-50 border-teal-300 text-teal-900',
            self::VendorPickup => 'bg-slate-100 border-slate-300 text-slate-800',
            self::VendorFull => 'bg-orange-50 border-orange-300 text-orange-900',
            self::Other => 'bg-slate-50 border-slate-300 text-slate-800',
        };
    }

    /**
     * セレクトボックス等の選択肢一覧を取得
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->icon().' '.$case->label();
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
