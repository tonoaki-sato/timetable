<?php

namespace App\Presenters;

use App\Models\Area;

class AreaPresenter
{
    public function __construct(
        protected Area $area
    ) {}

    /**
     * 詳細・編集モーダル用ペイロード配列を生成
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     location_id: ?int,
     *     location_name: ?string,
     *     location_type_label: ?string,
     *     notes: ?string,
     *     display_order: int,
     *     is_active: bool,
     *     booth_facility_masters_count: int,
     *     festival_editions_count: int,
     *     update_url: string,
     *     destroy_url: string
     * }
     */
    public function toModalPayload(): array
    {
        return [
            'id' => (int) $this->area->id,
            'name' => (string) $this->area->name,
            'location_id' => $this->area->location_id !== null ? (int) $this->area->location_id : null,
            'location_name' => $this->area->location?->name,
            'location_type_label' => $this->area->location?->type?->label,
            'notes' => $this->area->notes,
            'display_order' => (int) $this->area->display_order,
            'is_active' => (bool) $this->area->is_active,
            'booth_facility_masters_count' => (int) ($this->area->booth_facility_masters_count ?? $this->area->boothFacilityMasters()->count()),
            'festival_editions_count' => (int) ($this->area->festival_editions_count ?? $this->area->boothFacilityMasters()->distinct()->count('festival_edition_id')),
            'update_url' => route('areas.update', $this->area),
            'destroy_url' => route('areas.destroy', $this->area),
        ];
    }
}
