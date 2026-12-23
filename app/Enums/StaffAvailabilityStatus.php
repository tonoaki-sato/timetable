<?php

namespace App\Enums;

enum StaffAvailabilityStatus: string
{
    case HqStandby = 'hq_standby';
    case Available = 'available';
    case BusyRoutine = 'busy_routine';
    case BusySpot = 'busy_spot';
    case Dispatched = 'dispatched';
    case Pinned = 'pinned';

    /**
     * 日本語表示ラベルを取得
     */
    public function label(): string
    {
        return match ($this) {
            self::HqStandby => '本部待機',
            self::Available => '空き時間あり',
            self::BusyRoutine => '定常稼働中',
            self::BusySpot => 'スポット稼働中',
            self::Dispatched => '応援派遣中',
            self::Pinned => '専任固定・班長',
        };
    }

    /**
     * 短縮バッジラベルを取得
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::HqStandby => '本部待機',
            self::Available => '空き',
            self::BusyRoutine => '定常中',
            self::BusySpot => 'スポット中',
            self::Dispatched => '派遣中',
            self::Pinned => '固定/班長',
        };
    }

    /**
     * バッジ用 Tailwind CSS クラスを取得
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::HqStandby => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Available => 'bg-sky-50 text-sky-700 border-sky-200',
            self::BusyRoutine => 'bg-teal-50 text-teal-800 border-teal-200',
            self::BusySpot => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Dispatched => 'bg-orange-50 text-orange-700 border-orange-200',
            self::Pinned => 'bg-slate-100 text-slate-600 border-slate-300',
        };
    }

    /**
     * 応援派遣候補として選択可能か判定
     */
    public function isDispatchCandidate(): bool
    {
        return match ($this) {
            self::HqStandby, self::Available => true,
            default => false,
        };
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
