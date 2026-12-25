<?php

namespace App\Services\VisitorMap;

use App\DTOs\VisitorMap\VisitorMapSyncDiffDTO;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use App\Models\VisitorMapSpot;
use Illuminate\Support\Collection;

class VisitorMapDiffCalculator
{
    /**
     * 会場配置・白地図と現在の来場者マップスポットの差分DTOを算出
     *
     * @param  array{spots: list<array<string, mixed>>, facilities: list<array<string, mixed>>}  $extracted
     * @param  Collection<int, VisitorMapSpot>  $existingSpots
     */
    public function calculate(VisitorMap $visitorMap, array $extracted, Collection $existingSpots): VisitorMapSyncDiffDTO
    {
        $existingByMasterId = $existingSpots->whereNotNull('booth_facility_master_id')->keyBy('booth_facility_master_id');

        $diffItems = [];
        $added = 0;
        $updated = 0;
        $moved = 0;
        $removed = 0;
        $matchedSpotIds = [];

        foreach ($extracted['spots'] as $entry) {
            /** @var VisitorMapSpot|null $current */
            $current = $existingByMasterId->get($entry['booth_facility_master_id']);
            if ($current === null && $entry['booth_code'] !== null && $entry['booth_code'] !== '') {
                $current = $existingSpots->first(function (VisitorMapSpot $s) use ($entry): bool {
                    return $s->booth_code !== null && $s->booth_code === $entry['booth_code'];
                });
            }

            if ($current === null) {
                $added++;
                $diffItems[] = [
                    'key' => 'add_'.$entry['booth_facility_master_id'],
                    'action' => 'add',
                    'action_label' => '新規追加',
                    'spot_id' => null,
                    'booth_facility_master_id' => $entry['booth_facility_master_id'],
                    'site_map_placement_id' => $entry['site_map_placement_id'],
                    'booth_code' => $entry['booth_code'],
                    'name' => $entry['name'],
                    'current_name' => null,
                    'description' => $entry['description'],
                    'sub_category' => $entry['sub_category'],
                    'category_id' => $entry['category_id'],
                    'map_section' => $entry['map_section']->value,
                    'pin_x' => $entry['pin_x'],
                    'pin_y' => $entry['pin_y'],
                    'is_cancelled' => $entry['is_cancelled'],
                ];

                continue;
            }

            $matchedSpotIds[] = $current->id;
            $posChanged = abs((float) $current->pin_x - $entry['pin_x']) > 4.0
                || abs((float) $current->pin_y - $entry['pin_y']) > 4.0
                || ($current->map_section?->value !== $entry['map_section']->value);
            $metaChanged = $current->name !== $entry['name']
                || $current->booth_code !== $entry['booth_code']
                || (bool) $current->is_cancelled !== $entry['is_cancelled'];

            if ($posChanged || $metaChanged) {
                $action = $posChanged ? 'move' : 'update';
                if ($posChanged) {
                    $moved++;
                } else {
                    $updated++;
                }

                $diffItems[] = [
                    'key' => $action.'_'.$current->id,
                    'action' => $action,
                    'action_label' => $posChanged ? '位置・情報更新' : '店舗情報変更',
                    'spot_id' => $current->id,
                    'booth_facility_master_id' => $entry['booth_facility_master_id'],
                    'site_map_placement_id' => $entry['site_map_placement_id'],
                    'booth_code' => $entry['booth_code'],
                    'name' => $entry['name'],
                    'current_name' => $current->name,
                    'description' => $entry['description'],
                    'sub_category' => $entry['sub_category'],
                    'category_id' => $entry['category_id'],
                    'map_section' => $entry['map_section']->value,
                    'pin_x' => $entry['pin_x'],
                    'pin_y' => $entry['pin_y'],
                    'is_cancelled' => $entry['is_cancelled'],
                ];
            }
        }

        foreach ($existingSpots as $existing) {
            if ($existing->booth_facility_master_id !== null && ! in_array($existing->id, $matchedSpotIds, true)) {
                $removed++;
                $diffItems[] = [
                    'key' => 'remove_'.$existing->id,
                    'action' => 'remove',
                    'action_label' => '元データから削除/取消',
                    'spot_id' => $existing->id,
                    'booth_facility_master_id' => $existing->booth_facility_master_id,
                    'site_map_placement_id' => null,
                    'booth_code' => $existing->booth_code,
                    'name' => $existing->name,
                    'current_name' => $existing->name,
                    'description' => $existing->description,
                    'sub_category' => $existing->sub_category,
                    'category_id' => $existing->visitor_map_category_id,
                    'map_section' => ($existing->map_section ?? VisitorMapSection::North)->value,
                    'pin_x' => (float) $existing->pin_x,
                    'pin_y' => (float) $existing->pin_y,
                    'is_cancelled' => true,
                ];
            }
        }

        return new VisitorMapSyncDiffDTO(
            festivalEditionId: (int) $visitorMap->festival_edition_id,
            festivalEditionName: (string) ($visitorMap->festivalEdition?->name ?? '開催回次'),
            items: $diffItems,
            facilityItems: array_map(static function (array $f): array {
                return [
                    'booth_facility_master_id' => $f['booth_facility_master_id'],
                    'site_map_placement_id' => $f['site_map_placement_id'],
                    'facility_kind' => $f['facility_kind']->value,
                    'label' => $f['label'],
                    'map_section' => $f['map_section']->value,
                    'pos_x' => $f['pos_x'],
                    'pos_y' => $f['pos_y'],
                    'color_hex' => $f['color_hex'],
                    'show_in_legend' => $f['show_in_legend'],
                ];
            }, $extracted['facilities']),
            addedCount: $added,
            updatedCount: $updated,
            movedCount: $moved,
            removedCount: $removed,
        );
    }
}
