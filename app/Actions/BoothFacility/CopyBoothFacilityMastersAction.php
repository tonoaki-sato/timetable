<?php

namespace App\Actions\BoothFacility;

use App\DTOs\CopyBoothFacilityMastersOptionsDTO;
use App\Enums\SiteMapType;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use Illuminate\Support\Facades\DB;

class CopyBoothFacilityMastersAction
{
    /**
     * 別開催回次からブース・設備マスター（参加日程・直接資機材・任意の白地図配置）をコピー
     *
     * @return array{masters_count: int, placements_count: int}
     */
    public function execute(CopyBoothFacilityMastersOptionsDTO $options): array
    {
        return DB::transaction(function () use ($options): array {
            $source = $options->sourceEdition;
            $target = $options->targetEdition;

            if ($options->overwrite) {
                $target->boothFacilityMasters()->delete();
            }

            $existingKeys = [];
            foreach ($target->boothFacilityMasters()->get() as $existingMaster) {
                $existingKeys[$this->buildNaturalKey($existingMaster)] = true;
            }

            $sourceMasters = BoothFacilityMaster::with(['equipments'])
                ->where('festival_edition_id', $source->id)
                ->orderBy('id')
                ->get();

            $oldToNewMasterId = [];
            $mastersCount = 0;

            foreach ($sourceMasters as $sourceMaster) {
                $naturalKey = $this->buildNaturalKey($sourceMaster);
                if (! $options->overwrite && isset($existingKeys[$naturalKey])) {
                    continue;
                }

                $newMaster = BoothFacilityMaster::create([
                    'festival_edition_id' => $target->id,
                    'area_id' => $sourceMaster->area_id,
                    'name' => $sourceMaster->name,
                    'category' => $sourceMaster->category,
                    'participation_days' => $sourceMaster->participationDayEnum()->value,
                    'booth_type' => $sourceMaster->booth_type,
                    'vendor_id' => $sourceMaster->vendor_id,
                    'location_description' => $sourceMaster->location_description,
                    'notes' => $sourceMaster->notes,
                ]);

                foreach ($sourceMaster->equipments as $eq) {
                    $newMaster->equipments()->create([
                        'equipment_id' => $eq->equipment_id,
                        'quantity' => $eq->quantity,
                        'notes' => $eq->notes,
                    ]);
                }

                $oldToNewMasterId[$sourceMaster->id] = $newMaster->id;
                $existingKeys[$naturalKey] = true;
                $mastersCount++;
            }

            $placementsCount = 0;

            if ($options->copyMapPlacements && $oldToNewMasterId !== []) {
                $placementsCount = $this->copySiteMapPlacements($source, $target, $oldToNewMasterId);
            }

            return [
                'masters_count' => $mastersCount,
                'placements_count' => $placementsCount,
            ];
        });
    }

    /**
     * 複製元回次のブース・設備配置図から、同一ベースマップを持つ複製先回次の図面へ配置座標を複製
     *
     * @param  array<int, int>  $oldToNewMasterId
     */
    protected function copySiteMapPlacements(
        FestivalEdition $source,
        FestivalEdition $target,
        array $oldToNewMasterId,
    ): int {
        $sourceMaps = SiteMap::query()
            ->where('festival_edition_id', $source->id)
            ->where('map_type', SiteMapType::BoothFacility->value)
            ->orderBy('id')
            ->get();

        if ($sourceMaps->isEmpty()) {
            return 0;
        }

        $targetMapsByBaseId = SiteMap::query()
            ->where('festival_edition_id', $target->id)
            ->where('map_type', SiteMapType::BoothFacility->value)
            ->orderByDesc('id')
            ->get()
            ->keyBy('site_base_map_id');

        $sourcePlacements = SiteMapPlacement::query()
            ->whereIn('site_map_id', $sourceMaps->pluck('id'))
            ->whereIn('booth_facility_master_id', array_keys($oldToNewMasterId))
            ->orderBy('id')
            ->get()
            ->groupBy('site_map_id');

        $placementRows = [];
        $now = now()->format('Y-m-d H:i:s');

        foreach ($sourceMaps as $sourceMap) {
            $mapPlacements = $sourcePlacements->get($sourceMap->id);
            if ($mapPlacements === null || $mapPlacements->isEmpty()) {
                continue;
            }

            /** @var SiteMap|null $targetMap */
            $targetMap = $targetMapsByBaseId->get($sourceMap->site_base_map_id);
            if ($targetMap === null) {
                $targetMap = SiteMap::create([
                    'festival_edition_id' => $target->id,
                    'site_base_map_id' => $sourceMap->site_base_map_id,
                    'title' => "{$target->name} ブース・設備配置図",
                    'map_type' => SiteMapType::BoothFacility->value,
                ]);
                $targetMapsByBaseId->put($sourceMap->site_base_map_id, $targetMap);
            }

            $existingTargetMasterIds = SiteMapPlacement::query()
                ->where('site_map_id', $targetMap->id)
                ->pluck('booth_facility_master_id')
                ->flip()
                ->all();

            $existingTargetCodes = SiteMapPlacement::query()
                ->where('site_map_id', $targetMap->id)
                ->whereNotNull('code')
                ->pluck('code')
                ->map(static fn (mixed $c): string => strtoupper(trim((string) $c)))
                ->filter()
                ->flip()
                ->all();

            foreach ($mapPlacements as $sourcePlacement) {
                $newMasterId = $oldToNewMasterId[$sourcePlacement->booth_facility_master_id] ?? null;
                if ($newMasterId === null || isset($existingTargetMasterIds[$newMasterId])) {
                    continue;
                }
                $existingTargetMasterIds[$newMasterId] = true;

                $rawCode = trim((string) ($sourcePlacement->code ?? ''));
                $normalizedCode = $rawCode !== '' ? strtoupper($rawCode) : null;
                if ($normalizedCode !== null && isset($existingTargetCodes[$normalizedCode])) {
                    $normalizedCode = null;
                } elseif ($normalizedCode !== null) {
                    $existingTargetCodes[$normalizedCode] = true;
                }

                $placementRows[] = [
                    'site_map_id' => $targetMap->id,
                    'booth_facility_master_id' => $newMasterId,
                    'code' => $normalizedCode,
                    'shape' => $sourcePlacement->shape instanceof \BackedEnum
                        ? $sourcePlacement->shape->value
                        : (string) $sourcePlacement->shape,
                    'label_override' => $sourcePlacement->label_override,
                    'font_size' => $sourcePlacement->font_size,
                    'pos_x' => $sourcePlacement->pos_x,
                    'pos_y' => $sourcePlacement->pos_y,
                    'width' => $sourcePlacement->width,
                    'height' => $sourcePlacement->height,
                    'rotation' => $sourcePlacement->rotation,
                    'is_rotation_locked' => (bool) $sourcePlacement->is_rotation_locked,
                    'show_hygiene_circle' => (bool) $sourcePlacement->show_hygiene_circle,
                    'arc_start_angle' => $sourcePlacement->arc_start_angle,
                    'arc_end_angle' => $sourcePlacement->arc_end_angle,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($placementRows === []) {
            return 0;
        }

        foreach (array_chunk($placementRows, 500) as $chunk) {
            SiteMapPlacement::insert($chunk);
        }

        return count($placementRows);
    }

    /**
     * overwrite=false 時の重複スキップ判定用自然キーを生成
     */
    protected function buildNaturalKey(BoothFacilityMaster $master): string
    {
        $categoryValue = $master->categoryEnum()?->value ?? (string) $master->category;

        return implode('|', [
            (string) ($master->area_id ?? 0),
            $categoryValue,
            mb_strtolower(trim((string) ($master->name ?? ''))),
            (string) ($master->vendor_id ?? 0),
            mb_strtolower(trim((string) ($master->location_description ?? ''))),
        ]);
    }
}
