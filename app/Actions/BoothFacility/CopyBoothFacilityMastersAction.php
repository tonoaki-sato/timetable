<?php

namespace App\Actions\BoothFacility;

use App\DTOs\CopyBoothFacilityMastersOptionsDTO;
use App\Models\SiteMapPlacement;
use App\Repositories\Contracts\TimetableCloneRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CopyBoothFacilityMastersAction
{
    public function __construct(
        protected TimetableCloneRepositoryInterface $cloneRepository,
    ) {}

    /**
     * 別運行日からブース・設備マスター（資機材・同開催回時のござ市割当・任意の図面配置）をコピー
     *
     * @return array{masters_count: int, placements_count: int}
     */
    public function execute(CopyBoothFacilityMastersOptionsDTO $options): array
    {
        return DB::transaction(function () use ($options): array {
            $source = $options->sourceTimetable;
            $target = $options->targetTimetable;

            if ($options->overwrite) {
                $target->boothFacilityMasters()->delete();
            }

            $existingCodes = $target->boothFacilityMasters()
                ->pluck('code')
                ->map(static fn (mixed $c): string => strtoupper(trim((string) $c)))
                ->flip()
                ->all();

            $sourceMasters = $this->cloneRepository->getBoothFacilityMasters($source->id);
            $sameEdition = $source->festival_edition_id !== null
                && $target->festival_edition_id !== null
                && (int) $source->festival_edition_id === (int) $target->festival_edition_id;

            $oldToNewMasterId = [];
            $mastersCount = 0;

            foreach ($sourceMasters as $sourceMaster) {
                $normalizedCode = strtoupper(trim((string) $sourceMaster->code));
                if (! $options->overwrite && isset($existingCodes[$normalizedCode])) {
                    continue;
                }

                $newMaster = $this->cloneRepository->createBoothFacilityMaster([
                    'timetable_id' => $target->id,
                    'area_id' => $sourceMaster->area_id,
                    'code' => $sourceMaster->code,
                    'name' => $sourceMaster->name,
                    'category' => $sourceMaster->category,
                    'booth_type' => $sourceMaster->booth_type,
                    'vendor_id' => $sourceMaster->vendor_id,
                    'location_description' => $sourceMaster->location_description,
                    'notes' => $sourceMaster->notes,
                ]);

                if ($sameEdition && $sourceMaster->gozaBoothAssignment !== null) {
                    $newMaster->gozaBoothAssignment()->create([
                        'goza_application_id' => $sourceMaster->gozaBoothAssignment->goza_application_id,
                        'booth_units' => $sourceMaster->gozaBoothAssignment->booth_units,
                    ]);
                } elseif ($sourceMaster->gozaBoothAssignment === null) {
                    foreach ($sourceMaster->equipments as $eq) {
                        $newMaster->equipments()->create([
                            'equipment_id' => $eq->equipment_id,
                            'quantity' => $eq->quantity,
                            'notes' => $eq->notes,
                        ]);
                    }
                }

                $oldToNewMasterId[$sourceMaster->id] = $newMaster->id;
                $existingCodes[$normalizedCode] = true;
                $mastersCount++;
            }

            $placementsCount = 0;

            if ($options->copyMapPlacements && $oldToNewMasterId !== []) {
                if ($options->syncBaseMapOnPlacementCopy && $source->site_base_map_id !== null) {
                    $this->cloneRepository->updateTimetableBaseMap($target, (int) $source->site_base_map_id);
                }

                $sourcePlacements = $this->cloneRepository->getSiteMapPlacements($source->id);
                $existingPairs = [];
                if (! $options->overwrite) {
                    $targetPlacements = SiteMapPlacement::query()
                        ->whereIn('booth_facility_master_id', array_values($oldToNewMasterId))
                        ->get(['site_base_map_id', 'booth_facility_master_id']);
                    foreach ($targetPlacements as $tp) {
                        $existingPairs[$tp->site_base_map_id.'-'.$tp->booth_facility_master_id] = true;
                    }
                }

                $placementRows = [];
                $now = now()->format('Y-m-d H:i:s');

                foreach ($sourcePlacements as $sourcePlacement) {
                    $newMasterId = $oldToNewMasterId[$sourcePlacement->booth_facility_master_id] ?? null;
                    if ($newMasterId === null) {
                        continue;
                    }

                    $pairKey = $sourcePlacement->site_base_map_id.'-'.$newMasterId;
                    if (isset($existingPairs[$pairKey])) {
                        continue;
                    }
                    $existingPairs[$pairKey] = true;

                    $placementRows[] = [
                        'site_base_map_id' => $sourcePlacement->site_base_map_id,
                        'booth_facility_master_id' => $newMasterId,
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
                    $placementsCount++;
                }

                $this->cloneRepository->insertSiteMapPlacements($placementRows);
            }

            return [
                'masters_count' => $mastersCount,
                'placements_count' => $placementsCount,
            ];
        });
    }
}
