<?php

namespace App\Services\VisitorMap;

use App\Enums\BoothFacilityCategory;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\BoothFacilityMaster;
use App\Models\SiteMapPlacement;

class SiteMapToVisitorCoordinateMapper
{
    public const float LANE_A_Y = 114.0;

    public const float LANE_B_Y = 188.0;

    public const float PARKING_ROW_1_Y = 252.0;

    public const float PARKING_ROW_2_Y = 288.0;

    public const float HQ_X = 496.0;

    public const float HQ_Y = 188.0;

    /**
     * 白地図配置（または会場配置コード/エリア）をデフォルメSVG正規化座標 (960 x 330) へ写像
     *
     * @return array{map_section: VisitorMapSection, x: float, y: float}
     */
    public function map(?SiteMapPlacement $placement, ?BoothFacilityMaster $master = null): array
    {
        if ($placement !== null) {
            return $this->mapFromPlacement((float) $placement->pos_x, (float) $placement->pos_y, $master);
        }

        if ($master !== null) {
            return $this->mapFromMasterFallback($master);
        }

        return [
            'map_section' => VisitorMapSection::North,
            'x' => 480.0,
            'y' => 114.0,
        ];
    }

    /**
     * 白地図 CAD 座標 (0 0 842 1191) からの決定論的写像
     *
     * @return array{map_section: VisitorMapSection, x: float, y: float}
     */
    public function mapFromPlacement(float $posX, float $posY, ?BoothFacilityMaster $master = null): array
    {
        $isNorthHalf = $posX < 460.0;
        $code = strtoupper(trim((string) ($master?->code ?? '')));
        $areaName = $this->resolveAreaName($master);
        $isMainStreetCode = preg_match('/^[AB]\d+/i', $code) === 1;
        $isKitchenCarCode = str_starts_with($code, 'KC-') || str_contains($areaName, '北川') || str_contains($areaName, '長島');
        $isSsParkingCode = str_starts_with($code, 'SS-') || str_starts_with($code, 'NURSE') || str_contains($areaName, 'S&S');

        if ($isNorthHalf) {
            // S&S前駐車場 (x < 280, y: 560..780 ※メイン通りB列コードを除く)
            if (! $isMainStreetCode && ($isSsParkingCode || ($posX < 280.0 && $posY >= 560.0 && $posY <= 780.0))) {
                $x = $this->scaleClamped($posX, 20.0, 260.0, 210.0, 498.0);
                $y = $this->scaleClamped($posY, 580.0, 760.0, self::PARKING_ROW_1_Y, self::PARKING_ROW_2_Y);

                return [
                    'map_section' => VisitorMapSection::North,
                    'x' => round($x, 2),
                    'y' => round($y, 2),
                ];
            }

            // 長島（旧北川）駐車場 (x < 280 かつ y > 800、または KC- / 北川・長島エリア ※B20等のB列コードを除外)
            if (! $isMainStreetCode && ($isKitchenCarCode || ($posX < 280.0 && $posY > 800.0))) {
                $x = $this->scaleClamped($posX, 180.0, 275.0, 560.0, 882.0);
                $y = $this->scaleClamped($posY, 850.0, 960.0, self::PARKING_ROW_1_Y, self::PARKING_ROW_2_Y);

                return [
                    'map_section' => VisitorMapSection::North,
                    'x' => round($x, 2),
                    'y' => round($y, 2),
                ];
            }

            // 左半面メイン通り（東側A列: pos_x >= 335 / 西側B列: pos_x < 335）
            if ($posX < 335.0) {
                $isHq = $master?->categoryEnum() === BoothFacilityCategory::Headquarters
                    || str_starts_with($code, 'HQ-');
                if ($isHq || ($posY >= 700.0 && $posY <= 740.0 && $posX <= 315.0)) {
                    return [
                        'map_section' => VisitorMapSection::North,
                        'x' => self::HQ_X,
                        'y' => self::HQ_Y,
                    ];
                }

                $x = $this->scaleClamped($posY, 180.0, 1040.0, 114.0, 846.0);
                // 本陣ピン周辺 (474..518) を回避
                if ($x >= 474.0 && $x <= 518.0) {
                    $x = $x < self::HQ_X ? 456.0 : 536.0;
                }

                return [
                    'map_section' => VisitorMapSection::North,
                    'x' => round($x, 2),
                    'y' => self::LANE_B_Y,
                ];
            }

            $x = $this->scaleClamped($posY, 115.0, 1045.0, 108.0, 856.0);

            return [
                'map_section' => VisitorMapSection::North,
                'x' => round($x, 2),
                'y' => self::LANE_A_Y,
            ];
        }

        // 右半面（南側）: 税務署前駐車場 (480 <= pos_x < 655, 570 <= pos_y <= 780)
        if (! $isMainStreetCode && $posX < 655.0 && $posY >= 570.0 && $posY <= 780.0) {
            $x = $this->scaleClamped($posX, 520.0, 640.0, 424.0, 706.0);
            $y = $this->scaleClamped($posY, 620.0, 750.0, self::PARKING_ROW_1_Y, self::PARKING_ROW_2_Y);

            return [
                'map_section' => VisitorMapSection::South,
                'x' => round($x, 2),
                'y' => round($y, 2),
            ];
        }

        // 右半面メイン通り（東側A列: pos_x >= 705 / 西側B列: pos_x < 705）
        if ($posX < 705.0) {
            $x = $this->scaleClamped($posY, 120.0, 1050.0, 114.0, 806.0);
            // 郵便局側支道 (340..394) を回避
            if ($x >= 340.0 && $x <= 394.0) {
                $x = $x < 367.0 ? 336.0 : 398.0;
            }

            return [
                'map_section' => VisitorMapSection::South,
                'x' => round($x, 2),
                'y' => self::LANE_B_Y,
            ];
        }

        $x = $this->scaleClamped($posY, 120.0, 1050.0, 108.0, 806.0);
        // ケントパレス近辺支道 (200..256) を回避
        if ($x >= 200.0 && $x <= 256.0) {
            $x = $x < 228.0 ? 198.0 : 258.0;
        }

        return [
            'map_section' => VisitorMapSection::South,
            'x' => round($x, 2),
            'y' => self::LANE_A_Y,
        ];
    }

    /**
     * Placement 未登録時の BoothFacilityMaster エリア・コードベースフォールバック写像
     *
     * @return array{map_section: VisitorMapSection, x: float, y: float}
     */
    protected function mapFromMasterFallback(BoothFacilityMaster $item): array
    {
        $code = strtoupper((string) $item->code);
        $areaName = $this->resolveAreaName($item);

        if (str_contains($areaName, 'S&S') || str_starts_with($code, 'SS-') || str_starts_with($code, 'NURSE')) {
            return [
                'map_section' => VisitorMapSection::North,
                'x' => 300.0,
                'y' => 262.0,
            ];
        }

        if (str_contains($areaName, '北川') || str_contains($areaName, '長島') || str_starts_with($code, 'KC-')) {
            return [
                'map_section' => VisitorMapSection::North,
                'x' => 640.0,
                'y' => 262.0,
            ];
        }

        if (str_contains($areaName, '税務署') || str_starts_with($code, 'TAX-') || str_starts_with($code, 'FA-')) {
            return [
                'map_section' => VisitorMapSection::South,
                'x' => 560.0,
                'y' => 266.0,
            ];
        }

        if (str_starts_with($code, 'HQ-') || $item->categoryEnum() === BoothFacilityCategory::Headquarters) {
            return [
                'map_section' => VisitorMapSection::North,
                'x' => 496.0,
                'y' => 188.0,
            ];
        }

        if (preg_match('/^A(\d+)/', $code, $m) === 1) {
            $num = (int) $m[1];
            if ($num >= 31) {
                $x = $this->scaleClamped((float) (51 - $num), 0.0, 20.0, 108.0, 856.0);

                return [
                    'map_section' => VisitorMapSection::North,
                    'x' => round($x, 2),
                    'y' => 114.0,
                ];
            }

            $x = $this->scaleClamped((float) (30 - $num), 0.0, 29.0, 108.0, 806.0);
            if ($x >= 200.0 && $x <= 256.0) {
                $x = $x < 228.0 ? 196.0 : 264.0;
            }

            return [
                'map_section' => VisitorMapSection::South,
                'x' => round($x, 2),
                'y' => 114.0,
            ];
        }

        if (preg_match('/^B(\d+)/', $code, $m) === 1) {
            $num = (int) $m[1];
            if ($num >= 18) {
                $x = $this->scaleClamped((float) (30 - $num), 0.0, 12.0, 114.0, 846.0);
                if ($x >= 474.0 && $x <= 518.0) {
                    $x = $x < 496.0 ? 460.0 : 532.0;
                }

                return [
                    'map_section' => VisitorMapSection::North,
                    'x' => round($x, 2),
                    'y' => 188.0,
                ];
            }

            $x = $this->scaleClamped((float) (17 - $num), 0.0, 16.0, 114.0, 806.0);
            if ($x >= 340.0 && $x <= 394.0) {
                $x = $x < 367.0 ? 330.0 : 404.0;
            }

            return [
                'map_section' => VisitorMapSection::South,
                'x' => round($x, 2),
                'y' => 188.0,
            ];
        }

        return [
            'map_section' => VisitorMapSection::North,
            'x' => 480.0,
            'y' => 114.0,
        ];
    }

    protected function resolveAreaName(?BoothFacilityMaster $master): string
    {
        if ($master === null || ! $master->relationLoaded('area')) {
            return '';
        }

        return (string) ($master->area?->name ?? '');
    }

    protected function scaleClamped(float $val, float $inMin, float $inMax, float $outMin, float $outMax): float
    {
        if ($inMax <= $inMin) {
            return ($outMin + $outMax) / 2.0;
        }

        $ratio = ($val - $inMin) / ($inMax - $inMin);
        $clamped = max(0.0, min(1.0, $ratio));

        return $outMin + $clamped * ($outMax - $outMin);
    }
}
