<?php

namespace App\Services\VisitorMap;

use App\DTOs\VisitorMap\VisitorMapRenumberResultDTO;
use App\Enums\VisitorMap\VisitorBaseMapSource;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use App\Models\VisitorMapSpot;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;

class VisitorMapSpotRenumberingService
{
    public const float LANE_A_MAX_Y = 151.0;

    public const float LANE_B_MAX_Y = 218.0;

    public const float PARKING_ROW_SPLIT_Y = 270.0;

    public const float NORTH_PARKING_SPLIT_X = 528.0;

    public const float SOUTH_PARKING_SPLIT_X = 380.0;

    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
    ) {}

    /**
     * 空間位置ベースで表示スポットへ 1..M の連番を振り直し、非表示スポットは番号を詰めて末尾（M+1..N）へ退避する
     */
    public function renumberBySpatialPosition(VisitorMap $visitorMap): VisitorMapRenumberResultDTO
    {
        $allSpots = $visitorMap->spots()->orderBy('id')->get();
        if ($allSpots->isEmpty()) {
            return new VisitorMapRenumberResultDTO(0, 0, 0, []);
        }

        $previousNumbers = [];
        $activeBySection = [
            VisitorMapSection::North->value => [],
            VisitorMapSection::South->value => [],
        ];
        $hiddenSpots = [];

        foreach ($allSpots as $spot) {
            $previousNumbers[] = [
                'id' => (int) $spot->id,
                'pin_number' => (int) $spot->pin_number,
                'display_order' => (int) $spot->display_order,
            ];

            if ($this->isVisibleSpot($spot)) {
                $sectionKey = ($spot->map_section ?? VisitorMapSection::North)->value;
                $activeBySection[$sectionKey][] = $spot;
            } else {
                $hiddenSpots[] = $spot;
            }
        }

        $orderedActive = array_merge(
            $this->sortSectionSpotsSpatially($visitorMap, VisitorMapSection::North, $activeBySection[VisitorMapSection::North->value]),
            $this->sortSectionSpotsSpatially($visitorMap, VisitorMapSection::South, $activeBySection[VisitorMapSection::South->value]),
        );

        usort($hiddenSpots, function (VisitorMapSpot $a, VisitorMapSpot $b): int {
            $sectionRankA = ($a->map_section ?? VisitorMapSection::North) === VisitorMapSection::North ? 0 : 1;
            $sectionRankB = ($b->map_section ?? VisitorMapSection::North) === VisitorMapSection::North ? 0 : 1;

            return ($sectionRankA <=> $sectionRankB)
                ?: ((int) $a->pin_number <=> (int) $b->pin_number)
                ?: ((int) $a->display_order <=> (int) $b->display_order)
                ?: ((int) $a->id <=> (int) $b->id);
        });

        $assignments = [];
        $nextPin = 1;
        $nextOrder = 10;
        $changedCount = 0;

        foreach (array_merge($orderedActive, $hiddenSpots) as $spot) {
            if ((int) $spot->pin_number !== $nextPin || (int) $spot->display_order !== $nextOrder) {
                $changedCount++;
            }

            $assignments[] = [
                'id' => (int) $spot->id,
                'pin_number' => $nextPin,
                'display_order' => $nextOrder,
            ];

            $nextPin++;
            $nextOrder += 10;
        }

        $this->repository->applySpotNumbers($visitorMap, $assignments);

        return new VisitorMapRenumberResultDTO(
            activeCount: count($orderedActive),
            hiddenCount: count($hiddenSpots),
            changedCount: $changedCount,
            previousNumbers: $previousNumbers,
        );
    }

    protected function isVisibleSpot(VisitorMapSpot $spot): bool
    {
        return (bool) $spot->show_on_map || (bool) $spot->show_in_card_list;
    }

    /**
     * @param  list<VisitorMapSpot>  $spots
     * @return list<VisitorMapSpot>
     */
    protected function sortSectionSpotsSpatially(VisitorMap $visitorMap, VisitorMapSection $section, array $spots): array
    {
        if (count($spots) <= 1) {
            return $spots;
        }

        $baseMapSource = $visitorMap->base_map_source ?? VisitorBaseMapSource::Builtin;
        if ($baseMapSource === VisitorBaseMapSource::CustomUpload) {
            return $this->sortByRowBands($visitorMap, $spots);
        }

        return $this->sortByBuiltinZones($section, $spots);
    }

    /**
     * 内蔵デフォルメSVGのゾーン（A列→B列→駐車場左[上段→下段]→駐車場右[上段→下段]→座標未設定）でソート
     *
     * @param  list<VisitorMapSpot>  $spots
     * @return list<VisitorMapSpot>
     */
    protected function sortByBuiltinZones(VisitorMapSection $section, array $spots): array
    {
        $parkingSplitX = $section === VisitorMapSection::North
            ? self::NORTH_PARKING_SPLIT_X
            : self::SOUTH_PARKING_SPLIT_X;

        usort($spots, static function (VisitorMapSpot $a, VisitorMapSpot $b) use ($parkingSplitX): int {
            $hasCoordsA = $a->pin_x !== null && $a->pin_y !== null;
            $hasCoordsB = $b->pin_x !== null && $b->pin_y !== null;

            if (! $hasCoordsA && ! $hasCoordsB) {
                return ((int) $a->pin_number <=> (int) $b->pin_number)
                    ?: ((int) $a->display_order <=> (int) $b->display_order)
                    ?: ((int) $a->id <=> (int) $b->id);
            }

            if (! $hasCoordsA) {
                return 1;
            }

            if (! $hasCoordsB) {
                return -1;
            }

            $xA = (float) $a->pin_x;
            $yA = (float) $a->pin_y;
            $xB = (float) $b->pin_x;
            $yB = (float) $b->pin_y;

            $zoneA = self::resolveBuiltinZone($xA, $yA, $parkingSplitX);
            $zoneB = self::resolveBuiltinZone($xB, $yB, $parkingSplitX);
            if ($zoneA !== $zoneB) {
                return $zoneA <=> $zoneB;
            }

            $subRowA = $zoneA >= 2 ? ($yA < self::PARKING_ROW_SPLIT_Y ? 0 : 1) : 0;
            $subRowB = $zoneB >= 2 ? ($yB < self::PARKING_ROW_SPLIT_Y ? 0 : 1) : 0;

            return ($subRowA <=> $subRowB)
                ?: ($xA <=> $xB)
                ?: ($yA <=> $yB)
                ?: ((int) $a->pin_number <=> (int) $b->pin_number)
                ?: ((int) $a->display_order <=> (int) $b->display_order)
                ?: ((int) $a->id <=> (int) $b->id);
        });

        return $spots;
    }

    private static function resolveBuiltinZone(float $x, float $y, float $parkingSplitX): int
    {
        if ($y < self::LANE_A_MAX_Y) {
            return 0;
        }

        if ($y < self::LANE_B_MAX_Y) {
            return 1;
        }

        return $x < $parkingSplitX ? 2 : 3;
    }

    /**
     * カスタムアップロード地図向け：viewBox高さに応じた水平行バンドで上→下、行内は左→右でソート
     *
     * @param  list<VisitorMapSpot>  $spots
     * @return list<VisitorMapSpot>
     */
    protected function sortByRowBands(VisitorMap $visitorMap, array $spots): array
    {
        $withCoords = [];
        $withoutCoords = [];

        foreach ($spots as $spot) {
            if ($spot->pin_x !== null && $spot->pin_y !== null) {
                $withCoords[] = $spot;
            } else {
                $withoutCoords[] = $spot;
            }
        }

        usort($withCoords, static function (VisitorMapSpot $a, VisitorMapSpot $b): int {
            return ((float) $a->pin_y <=> (float) $b->pin_y)
                ?: ((float) $a->pin_x <=> (float) $b->pin_x)
                ?: ((int) $a->pin_number <=> (int) $b->pin_number)
                ?: ((int) $a->display_order <=> (int) $b->display_order)
                ?: ((int) $a->id <=> (int) $b->id);
        });

        $vb = $visitorMap->getViewboxRect();
        $rowTolerance = max(24.0, (float) $vb['height'] * 0.08);

        $bands = [];
        $currentBand = [];
        $bandAnchorY = null;

        foreach ($withCoords as $spot) {
            $y = (float) $spot->pin_y;
            if ($bandAnchorY === null || abs($y - $bandAnchorY) <= $rowTolerance) {
                if ($bandAnchorY === null) {
                    $bandAnchorY = $y;
                }
                $currentBand[] = $spot;
            } else {
                $bands[] = $currentBand;
                $currentBand = [$spot];
                $bandAnchorY = $y;
            }
        }

        if ($currentBand !== []) {
            $bands[] = $currentBand;
        }

        $ordered = [];
        foreach ($bands as $band) {
            usort($band, static function (VisitorMapSpot $a, VisitorMapSpot $b): int {
                return ((float) $a->pin_x <=> (float) $b->pin_x)
                    ?: ((float) $a->pin_y <=> (float) $b->pin_y)
                    ?: ((int) $a->pin_number <=> (int) $b->pin_number)
                    ?: ((int) $a->display_order <=> (int) $b->display_order)
                    ?: ((int) $a->id <=> (int) $b->id);
            });
            $ordered = array_merge($ordered, $band);
        }

        usort($withoutCoords, static function (VisitorMapSpot $a, VisitorMapSpot $b): int {
            return ((int) $a->pin_number <=> (int) $b->pin_number)
                ?: ((int) $a->display_order <=> (int) $b->display_order)
                ?: ((int) $a->id <=> (int) $b->id);
        });

        return array_merge($ordered, $withoutCoords);
    }
}
