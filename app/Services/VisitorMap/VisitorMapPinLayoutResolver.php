<?php

namespace App\Services\VisitorMap;

use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use App\Models\VisitorMapFacility;
use App\Models\VisitorMapSpot;
use Illuminate\Support\Facades\DB;

class VisitorMapPinLayoutResolver
{
    public const float MIN_SPOT_SPACING = 34.0;

    public const float MIN_FACILITY_SPACING = 40.0;

    /**
     * 初回生成・同期直前のスポット＆施設配列を重なりゼロ・水平整列済みの座標へ補正
     *
     * @param  list<array<string, mixed>>  $spots
     * @param  list<array<string, mixed>>  $facilities
     * @return array{spots: list<array<string, mixed>>, facilities: list<array<string, mixed>>}
     */
    public function resolveExtractedEntries(array $spots, array $facilities): array
    {
        foreach ([VisitorMapSection::North, VisitorMapSection::South] as $section) {
            $nodes = [];

            foreach ($spots as $idx => $spot) {
                $sec = $spot['map_section'] instanceof VisitorMapSection
                    ? $spot['map_section']
                    : VisitorMapSection::tryFrom((string) $spot['map_section']);
                if ($sec !== $section) {
                    continue;
                }

                $nodes[] = [
                    'kind' => 'spot',
                    'index' => $idx,
                    'x' => (float) ($spot['pin_x'] ?? 480.0),
                    'y' => (float) ($spot['pin_y'] ?? SiteMapToVisitorCoordinateMapper::LANE_A_Y),
                    'order' => $idx + 1,
                    'code' => (string) ($spot['booth_code'] ?? ''),
                    'is_hq' => false,
                ];
            }

            foreach ($facilities as $idx => $fac) {
                $sec = $fac['map_section'] instanceof VisitorMapSection
                    ? $fac['map_section']
                    : VisitorMapSection::tryFrom((string) $fac['map_section']);
                if ($sec !== $section) {
                    continue;
                }

                $facKind = $fac['facility_kind'] instanceof VisitorFacilityKind
                    ? $fac['facility_kind']
                    : VisitorFacilityKind::tryFrom((string) ($fac['facility_kind'] ?? ''));

                $nodes[] = [
                    'kind' => 'facility',
                    'index' => $idx,
                    'x' => (float) ($fac['pos_x'] ?? 480.0),
                    'y' => (float) ($fac['pos_y'] ?? SiteMapToVisitorCoordinateMapper::PARKING_ROW_2_Y),
                    'order' => 10000 + $idx,
                    'code' => '',
                    'is_hq' => $facKind === VisitorFacilityKind::Headquarters && $section === VisitorMapSection::North,
                ];
            }

            $resolved = $this->solveSection($section, $nodes);
            foreach ($resolved as $item) {
                if ($item['kind'] === 'spot') {
                    $spots[$item['index']]['pin_x'] = $item['x'];
                    $spots[$item['index']]['pin_y'] = $item['y'];
                } else {
                    $facilities[$item['index']]['pos_x'] = $item['x'];
                    $facilities[$item['index']]['pos_y'] = $item['y'];
                }
            }
        }

        return [
            'spots' => $spots,
            'facilities' => $facilities,
        ];
    }

    /**
     * 既存マップのピン・施設を各レーン／駐車場内で整列＆重なり解消し、Undo用の変更前座標を返す
     *
     * @return array{
     *     spots: list<array{id: int, pin_x: float, pin_y: float}>,
     *     facilities: list<array{id: int, pos_x: float, pos_y: float}>
     * }
     */
    public function alignMap(VisitorMap $visitorMap, ?VisitorMapSection $section = null): array
    {
        $spotsQuery = $visitorMap->spots()->where('show_on_map', true)->orderBy('pin_number')->orderBy('id');
        $facilitiesQuery = $visitorMap->facilities()->orderBy('id');

        if ($section !== null) {
            $spotsQuery->where('map_section', $section->value);
            $facilitiesQuery->where('map_section', $section->value);
        }

        $spots = $spotsQuery->get();
        $facilities = $facilitiesQuery->get();

        $previousSpots = [];
        $previousFacilities = [];

        foreach ($spots as $spot) {
            $previousSpots[] = [
                'id' => (int) $spot->id,
                'pin_x' => (float) ($spot->pin_x ?? 480.0),
                'pin_y' => (float) ($spot->pin_y ?? SiteMapToVisitorCoordinateMapper::LANE_A_Y),
            ];
        }

        foreach ($facilities as $fac) {
            $previousFacilities[] = [
                'id' => (int) $fac->id,
                'pos_x' => (float) ($fac->pos_x ?? 480.0),
                'pos_y' => (float) ($fac->pos_y ?? SiteMapToVisitorCoordinateMapper::PARKING_ROW_2_Y),
            ];
        }

        $targetSections = $section !== null ? [$section] : [VisitorMapSection::North, VisitorMapSection::South];

        DB::transaction(function () use ($spots, $facilities, $targetSections): void {
            foreach ($targetSections as $sec) {
                $nodes = [];

                foreach ($spots as $spot) {
                    if ($spot->map_section !== $sec) {
                        continue;
                    }
                    $nodes[] = [
                        'kind' => 'spot',
                        'model' => $spot,
                        'x' => (float) ($spot->pin_x ?? 480.0),
                        'y' => (float) ($spot->pin_y ?? SiteMapToVisitorCoordinateMapper::LANE_A_Y),
                        'order' => (int) $spot->pin_number,
                        'code' => (string) ($spot->booth_code ?? ''),
                        'is_hq' => false,
                    ];
                }

                foreach ($facilities as $fac) {
                    if ($fac->map_section !== $sec) {
                        continue;
                    }
                    $nodes[] = [
                        'kind' => 'facility',
                        'model' => $fac,
                        'x' => (float) ($fac->pos_x ?? 480.0),
                        'y' => (float) ($fac->pos_y ?? SiteMapToVisitorCoordinateMapper::PARKING_ROW_2_Y),
                        'order' => 10000 + (int) $fac->id,
                        'code' => '',
                        'is_hq' => $fac->facility_kind === VisitorFacilityKind::Headquarters && $sec === VisitorMapSection::North,
                    ];
                }

                $resolved = $this->solveSection($sec, $nodes);
                foreach ($resolved as $item) {
                    if ($item['kind'] === 'spot') {
                        /** @var VisitorMapSpot $spotModel */
                        $spotModel = $item['model'];
                        if (abs((float) $spotModel->pin_x - $item['x']) > 0.01 || abs((float) $spotModel->pin_y - $item['y']) > 0.01) {
                            $spotModel->update([
                                'pin_x' => $item['x'],
                                'pin_y' => $item['y'],
                            ]);
                        }
                    } else {
                        /** @var VisitorMapFacility $facModel */
                        $facModel = $item['model'];
                        if (abs((float) $facModel->pos_x - $item['x']) > 0.01 || abs((float) $facModel->pos_y - $item['y']) > 0.01) {
                            $facModel->update([
                                'pos_x' => $item['x'],
                                'pos_y' => $item['y'],
                            ]);
                        }
                    }
                }
            }
        });

        return [
            'spots' => $previousSpots,
            'facilities' => $previousFacilities,
        ];
    }

    /**
     * 一括座標スナップショットの復元（整列Undo用）
     *
     * @param  list<array{id: int, pin_x: float|int, pin_y: float|int}>  $spots
     * @param  list<array{id: int, pos_x: float|int, pos_y: float|int}>  $facilities
     */
    public function restorePositions(VisitorMap $visitorMap, array $spots, array $facilities): void
    {
        DB::transaction(function () use ($visitorMap, $spots, $facilities): void {
            if ($spots !== []) {
                $existingSpots = $visitorMap->spots()->whereIn('id', array_column($spots, 'id'))->get()->keyBy('id');
                foreach ($spots as $entry) {
                    $spot = $existingSpots->get((int) $entry['id']);
                    if ($spot instanceof VisitorMapSpot) {
                        $spot->update([
                            'pin_x' => round((float) $entry['pin_x'], 2),
                            'pin_y' => round((float) $entry['pin_y'], 2),
                        ]);
                    }
                }
            }

            if ($facilities !== []) {
                $existingFacs = $visitorMap->facilities()->whereIn('id', array_column($facilities, 'id'))->get()->keyBy('id');
                foreach ($facilities as $entry) {
                    $fac = $existingFacs->get((int) $entry['id']);
                    if ($fac instanceof VisitorMapFacility) {
                        $fac->update([
                            'pos_x' => round((float) $entry['pos_x'], 2),
                            'pos_y' => round((float) $entry['pos_y'], 2),
                        ]);
                    }
                }
            }
        });
    }

    /**
     * 1面（north / south）分のノード群をレーン別・駐車場別バケットへ割り振り、重なりゼロで配置確定する
     *
     * @param  list<array<string, mixed>>  $nodes
     * @return list<array<string, mixed>>
     */
    protected function solveSection(VisitorMapSection $section, array $nodes): array
    {
        $laneA = [];
        $laneBLeft = [];
        $laneBRight = [];
        $laneALeft = [];
        $laneARight = [];
        $parkingBoxes = [];
        $output = [];

        foreach ($nodes as $node) {
            if ($node['is_hq']) {
                $node['x'] = SiteMapToVisitorCoordinateMapper::HQ_X;
                $node['y'] = SiteMapToVisitorCoordinateMapper::HQ_Y;
                $output[] = $node;

                continue;
            }

            $bucket = $this->classifyBucket($node);

            if ($bucket === 'lane_a') {
                if ($section === VisitorMapSection::North) {
                    $laneA[] = $node;
                } elseif ((float) $node['x'] < 228.0) {
                    $laneALeft[] = $node;
                } else {
                    $laneARight[] = $node;
                }
            } elseif ($bucket === 'lane_b') {
                $splitX = $section === VisitorMapSection::North ? SiteMapToVisitorCoordinateMapper::HQ_X : 367.0;
                if ((float) $node['x'] < $splitX) {
                    $laneBLeft[] = $node;
                } else {
                    $laneBRight[] = $node;
                }
            } else {
                $boxKey = $this->classifyParkingBoxKey($section, (float) $node['x']);
                $parkingBoxes[$boxKey][] = $node;
            }
        }

        if ($section === VisitorMapSection::North) {
            $output = array_merge(
                $output,
                $this->packSegment1D($laneA, 100.0, 910.0, SiteMapToVisitorCoordinateMapper::LANE_A_Y, self::MIN_SPOT_SPACING),
                $this->packSegment1D($laneBLeft, 104.0, 456.0, SiteMapToVisitorCoordinateMapper::LANE_B_Y, self::MIN_SPOT_SPACING),
                $this->packSegment1D($laneBRight, 536.0, 908.0, SiteMapToVisitorCoordinateMapper::LANE_B_Y, self::MIN_SPOT_SPACING),
            );
        } else {
            $output = array_merge(
                $output,
                $this->packSegment1D($laneALeft, 104.0, 198.0, SiteMapToVisitorCoordinateMapper::LANE_A_Y, self::MIN_SPOT_SPACING),
                $this->packSegment1D($laneARight, 258.0, 814.0, SiteMapToVisitorCoordinateMapper::LANE_A_Y, self::MIN_SPOT_SPACING),
                $this->packSegment1D($laneBLeft, 104.0, 336.0, SiteMapToVisitorCoordinateMapper::LANE_B_Y, self::MIN_SPOT_SPACING),
                $this->packSegment1D($laneBRight, 398.0, 814.0, SiteMapToVisitorCoordinateMapper::LANE_B_Y, self::MIN_SPOT_SPACING),
            );
        }

        $boxBounds = [
            'north_ss' => [204.0, 504.0],
            'north_nagashima' => [556.0, 896.0],
            'south_tax' => [410.0, 712.0],
            'south_post' => [228.0, 328.0],
        ];

        foreach ($parkingBoxes as $boxKey => $boxItems) {
            [$minX, $maxX] = $boxBounds[$boxKey] ?? [200.0, 800.0];
            $output = array_merge(
                $output,
                $this->packParkingBox(
                    $boxItems,
                    $minX,
                    $maxX,
                    SiteMapToVisitorCoordinateMapper::PARKING_ROW_1_Y,
                    SiteMapToVisitorCoordinateMapper::PARKING_ROW_2_Y,
                ),
            );
        }

        return $output;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    protected function classifyBucket(array $node): string
    {
        $code = strtoupper(trim((string) ($node['code'] ?? '')));
        if ($node['kind'] === 'spot' && preg_match('/^A\d+/i', $code) === 1) {
            return 'lane_a';
        }
        if ($node['kind'] === 'spot' && preg_match('/^B\d+/i', $code) === 1) {
            return 'lane_b';
        }

        $y = (float) ($node['y'] ?? 114.0);
        if ($y < 151.0) {
            return 'lane_a';
        }
        if ($y < 218.0) {
            return 'lane_b';
        }

        return 'parking';
    }

    protected function classifyParkingBoxKey(VisitorMapSection $section, float $x): string
    {
        if ($section === VisitorMapSection::North) {
            return $x < 528.0 ? 'north_ss' : 'north_nagashima';
        }

        return $x >= 380.0 ? 'south_tax' : 'south_post';
    }

    /**
     * 1次元レーン区間の安定等張投影による最小間隔保証配置
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    protected function packSegment1D(array $items, float $minX, float $maxX, float $laneY, float $preferredGap): array
    {
        $count = count($items);
        if ($count === 0) {
            return [];
        }

        usort($items, static fn (array $a, array $b): int => ((float) $a['x'] <=> (float) $b['x']) ?: ((int) $a['order'] <=> (int) $b['order']));

        if ($count === 1) {
            $items[0]['x'] = round(max($minX, min($maxX, (float) $items[0]['x'])), 2);
            $items[0]['y'] = $laneY;

            return $items;
        }

        $span = max(1.0, $maxX - $minX);
        $gap = min($preferredGap, $span / ($count - 1));

        $xs = [];
        foreach ($items as $item) {
            $xs[] = max($minX, min($maxX, (float) $item['x']));
        }

        // 前方スイープ：重なりを右方向へ押し出し
        for ($i = 1; $i < $count; $i++) {
            if ($xs[$i] < $xs[$i - 1] + $gap) {
                $xs[$i] = $xs[$i - 1] + $gap;
            }
        }

        // 右端超過時は右端へ収めて後方スイープ
        if ($xs[$count - 1] > $maxX) {
            $xs[$count - 1] = $maxX;
            for ($i = $count - 2; $i >= 0; $i--) {
                if ($xs[$i] > $xs[$i + 1] - $gap) {
                    $xs[$i] = $xs[$i + 1] - $gap;
                }
            }
        }

        // 左端すら超過する場合は均等配置へフォールバック
        if ($xs[0] < $minX) {
            $step = $span / ($count - 1);
            for ($i = 0; $i < $count; $i++) {
                $xs[$i] = $minX + ($i * $step);
            }
        }

        for ($i = 0; $i < $count; $i++) {
            $items[$i]['x'] = round($xs[$i], 2);
            $items[$i]['y'] = $laneY;
        }

        return $items;
    }

    /**
     * 駐車場エリア（1〜2段）の均等整列配置（スポット＋施設を重複なく配置）
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    protected function packParkingBox(array $items, float $minX, float $maxX, float $row1Y, float $row2Y): array
    {
        $count = count($items);
        if ($count === 0) {
            return [];
        }

        // スポットを上段・左寄り、施設を下段・右寄りに整然と並べる
        usort($items, static function (array $a, array $b): int {
            $kindA = $a['kind'] === 'spot' ? 0 : 1;
            $kindB = $b['kind'] === 'spot' ? 0 : 1;

            return ($kindA <=> $kindB)
                ?: ((float) $a['x'] <=> (float) $b['x'])
                ?: ((int) $a['order'] <=> (int) $b['order']);
        });

        $padMinX = $minX + 14.0;
        $padMaxX = $maxX - 14.0;
        $usableWidth = max(40.0, $padMaxX - $padMinX);

        $canFitOneRow = $count <= 4 && ($count <= 1 || ($usableWidth / ($count - 1)) >= self::MIN_FACILITY_SPACING);
        if ($canFitOneRow) {
            return $this->distributeRow($items, $padMinX, $padMaxX, $row1Y);
        }

        $row1Count = (int) ceil($count / 2);
        $row1Items = array_slice($items, 0, $row1Count);
        $row2Items = array_slice($items, $row1Count);

        return array_merge(
            $this->distributeRow($row1Items, $padMinX, $padMaxX, $row1Y),
            $this->distributeRow($row2Items, $padMinX, $padMaxX, $row2Y),
        );
    }

    /**
     * @param  list<array<string, mixed>>  $rowItems
     * @return list<array<string, mixed>>
     */
    protected function distributeRow(array $rowItems, float $minX, float $maxX, float $y): array
    {
        $n = count($rowItems);
        if ($n === 0) {
            return [];
        }

        if ($n === 1) {
            $rowItems[0]['x'] = round(($minX + $maxX) / 2.0, 2);
            $rowItems[0]['y'] = $y;

            return $rowItems;
        }

        $step = ($maxX - $minX) / ($n - 1);
        for ($i = 0; $i < $n; $i++) {
            $rowItems[$i]['x'] = round($minX + ($i * $step), 2);
            $rowItems[$i]['y'] = $y;
        }

        return $rowItems;
    }
}
