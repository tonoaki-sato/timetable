<?php

namespace App\Services;

use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use App\Models\VisitorMapFacility;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;

class VisitorMapFacilityService
{
    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createFacility(VisitorMap $visitorMap, array $data): VisitorMapFacility
    {
        $kind = VisitorFacilityKind::from((string) $data['facility_kind']);
        $section = VisitorMapSection::from((string) ($data['map_section'] ?? VisitorMapSection::North->value));

        return $this->repository->createFacility($visitorMap, [
            'map_section' => $section,
            'facility_kind' => $kind,
            'label' => $data['label'] ?? $kind->label(),
            'pos_x' => (float) ($data['pos_x'] ?? 480.0),
            'pos_y' => (float) ($data['pos_y'] ?? 188.0),
            'scale' => (float) ($data['scale'] ?? 1.00),
            'rotation' => (int) ($data['rotation'] ?? 0),
            'color_hex' => $data['color_hex'] ?? $kind->defaultColor(),
            'show_in_legend' => array_key_exists('show_in_legend', $data) ? (bool) $data['show_in_legend'] : true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateFacility(VisitorMapFacility $facility, array $data): VisitorMapFacility
    {
        $payload = [];
        foreach (['label', 'pos_x', 'pos_y', 'scale', 'rotation', 'color_hex', 'show_in_legend'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        if (array_key_exists('facility_kind', $data)) {
            $payload['facility_kind'] = VisitorFacilityKind::from((string) $data['facility_kind']);
        }
        if (array_key_exists('map_section', $data)) {
            $payload['map_section'] = VisitorMapSection::from((string) $data['map_section']);
        }

        return $this->repository->updateFacility($facility, $payload);
    }

    public function deleteFacility(VisitorMapFacility $facility): void
    {
        $this->repository->deleteFacility($facility);
    }
}
