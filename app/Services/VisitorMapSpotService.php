<?php

namespace App\Services;

use App\Enums\VisitorMap\VisitorMapSection;
use App\Enums\VisitorMap\VisitorSpotToiletType;
use App\Models\VisitorMap;
use App\Models\VisitorMapSpot;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;

class VisitorMapSpotService
{
    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSpot(VisitorMap $visitorMap, array $data): VisitorMapSpot
    {
        $pinNumber = isset($data['pin_number']) ? (int) $data['pin_number'] : $this->repository->getNextPinNumber($visitorMap);
        $section = isset($data['map_section']) ? VisitorMapSection::from((string) $data['map_section']) : VisitorMapSection::North;

        return $this->repository->createSpot($visitorMap, [
            'visitor_map_category_id' => $data['visitor_map_category_id'] ?? null,
            'map_section' => $section,
            'pin_number' => $pinNumber,
            'booth_code' => $data['booth_code'] ?? null,
            'name' => (string) $data['name'],
            'sub_category' => $data['sub_category'] ?? null,
            'description' => $data['description'] ?? null,
            'is_cancelled' => (bool) ($data['is_cancelled'] ?? false),
            'show_on_map' => array_key_exists('show_on_map', $data) ? (bool) $data['show_on_map'] : true,
            'show_in_card_list' => array_key_exists('show_in_card_list', $data) ? (bool) $data['show_in_card_list'] : true,
            'toilet_type' => (isset($data['toilet_type']) && $data['toilet_type'] !== '') ? VisitorSpotToiletType::from((string) $data['toilet_type']) : null,
            'has_nursing_room' => (bool) ($data['has_nursing_room'] ?? false),
            'pin_x' => $data['pin_x'] ?? 480.0,
            'pin_y' => $data['pin_y'] ?? 114.0,
            'label_text' => $data['label_text'] ?? null,
            'label_x' => $data['label_x'] ?? null,
            'label_y' => $data['label_y'] ?? null,
            'show_leader_line' => (bool) ($data['show_leader_line'] ?? false),
            'display_order' => (int) ($data['display_order'] ?? ($pinNumber * 10)),
            'notes' => $data['notes'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSpot(VisitorMapSpot $spot, array $data): VisitorMapSpot
    {
        $payload = [];
        $fields = [
            'visitor_map_category_id',
            'pin_number',
            'booth_code',
            'name',
            'sub_category',
            'description',
            'is_cancelled',
            'show_on_map',
            'show_in_card_list',
            'has_nursing_room',
            'pin_x',
            'pin_y',
            'label_text',
            'label_x',
            'label_y',
            'show_leader_line',
            'display_order',
            'notes',
        ];

        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        if (array_key_exists('map_section', $data)) {
            $payload['map_section'] = VisitorMapSection::from((string) $data['map_section']);
        }

        if (array_key_exists('toilet_type', $data)) {
            $payload['toilet_type'] = ($data['toilet_type'] !== null && $data['toilet_type'] !== '')
                ? VisitorSpotToiletType::from((string) $data['toilet_type'])
                : null;
        }

        return $this->repository->updateSpot($spot, $payload);
    }

    public function deleteSpot(VisitorMapSpot $spot): void
    {
        $this->repository->deleteSpot($spot);
    }

    public function swapPositions(VisitorMapSpot $first, VisitorMapSpot $second): void
    {
        $this->repository->swapSpotPositions($first, $second);
    }

    /**
     * 一括番号スナップショットの復元（連番整理Undo用）
     *
     * @param  list<array{id: int, pin_number: int, display_order: int}>  $entries
     */
    public function restoreNumbers(VisitorMap $visitorMap, array $entries): void
    {
        $this->repository->applySpotNumbers($visitorMap, $entries);
    }
}
