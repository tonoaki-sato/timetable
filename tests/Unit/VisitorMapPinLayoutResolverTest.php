<?php

namespace Tests\Unit;

use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Services\VisitorMap\VisitorMapPinLayoutResolver;
use PHPUnit\Framework\TestCase;

class VisitorMapPinLayoutResolverTest extends TestCase
{
    public function test_resolves_overlapping_lanes_and_parking_clusters_without_overlap(): void
    {
        $resolver = new VisitorMapPinLayoutResolver;

        $spots = [];
        // 北側A列に過密配置 (10ピンが同じ狭い範囲に集中)
        for ($i = 1; $i <= 10; $i++) {
            $spots[] = [
                'map_section' => VisitorMapSection::North,
                'booth_code' => 'A'.(52 - $i),
                'pin_x' => 300.0 + ($i * 2.0),
                'pin_y' => 114.0,
            ];
        }

        // 南側A列 ケントパレス右側に16ピン集中、左側に2ピン
        $spots[] = ['map_section' => VisitorMapSection::South, 'booth_code' => 'A25', 'pin_x' => 185.0, 'pin_y' => 114.0];
        $spots[] = ['map_section' => VisitorMapSection::South, 'booth_code' => 'A24', 'pin_x' => 190.0, 'pin_y' => 114.0];
        for ($i = 1; $i <= 16; $i++) {
            $spots[] = [
                'map_section' => VisitorMapSection::South,
                'booth_code' => 'A'.(24 - $i),
                'pin_x' => 450.0 + $i,
                'pin_y' => 114.0,
            ];
        }

        // 南側 税務署前駐車場に6スポット＋2施設が同一座標 (560, 266) で重複
        for ($i = 1; $i <= 6; $i++) {
            $spots[] = [
                'map_section' => VisitorMapSection::South,
                'booth_code' => 'TAX-0'.$i,
                'pin_x' => 560.0,
                'pin_y' => 266.0,
            ];
        }

        $facilities = [
            [
                'map_section' => VisitorMapSection::North,
                'facility_kind' => VisitorFacilityKind::Headquarters,
                'pos_x' => 496.0,
                'pos_y' => 188.0,
            ],
            [
                'map_section' => VisitorMapSection::South,
                'facility_kind' => VisitorFacilityKind::ToiletPaid,
                'pos_x' => 560.0,
                'pos_y' => 266.0,
            ],
            [
                'map_section' => VisitorMapSection::South,
                'facility_kind' => VisitorFacilityKind::FirstAid,
                'pos_x' => 560.0,
                'pos_y' => 266.0,
            ],
        ];

        $resolved = $resolver->resolveExtractedEntries($spots, $facilities);

        foreach ([VisitorMapSection::North, VisitorMapSection::South] as $section) {
            $points = [];
            foreach ($resolved['spots'] as $s) {
                if ($s['map_section'] !== $section) {
                    continue;
                }
                $points[] = ['x' => (float) $s['pin_x'], 'y' => (float) $s['pin_y'], 'code' => $s['booth_code']];
                $this->assertContains((float) $s['pin_y'], [114.0, 188.0, 252.0, 288.0]);

                if ($section === VisitorMapSection::South && (float) $s['pin_y'] === 114.0) {
                    // ケントパレス支道 (200..256) を跨がないこと
                    $this->assertTrue($s['pin_x'] <= 198.0 || $s['pin_x'] >= 258.0);
                }
            }

            foreach ($resolved['facilities'] as $f) {
                if ($f['map_section'] !== $section) {
                    continue;
                }
                $points[] = ['x' => (float) $f['pos_x'], 'y' => (float) $f['pos_y'], 'code' => $f['facility_kind']->value];
            }

            $n = count($points);
            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    $dist = hypot($points[$i]['x'] - $points[$j]['x'], $points[$i]['y'] - $points[$j]['y']);
                    $this->assertGreaterThanOrEqual(
                        31.0,
                        $dist,
                        "Overlap between {$points[$i]['code']} and {$points[$j]['code']}: {$dist}px"
                    );
                }
            }
        }

        // 北側本陣は固定座標 (496.0, 188.0) を維持
        $this->assertSame(496.0, $resolved['facilities'][0]['pos_x']);
        $this->assertSame(188.0, $resolved['facilities'][0]['pos_y']);
    }
}
