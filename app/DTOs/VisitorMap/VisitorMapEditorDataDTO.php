<?php

namespace App\DTOs\VisitorMap;

use App\Enums\VisitorMap\VisitorBaseMapSource;
use App\Enums\VisitorMap\VisitorCategoryIcon;
use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapLayoutTemplate;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Enums\VisitorMap\VisitorMapStatus;
use App\Enums\VisitorMap\VisitorMapThemeStyle;
use App\Enums\VisitorMap\VisitorSpotToiletType;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Models\VisitorMapFacility;
use App\Models\VisitorMapSpot;

readonly class VisitorMapEditorDataDTO
{
    /**
     * @param  array<string, mixed>  $map
     * @param  list<array<string, mixed>>  $categories
     * @param  list<array<string, mixed>>  $spots
     * @param  list<array<string, mixed>>  $facilities
     * @param  array<string, mixed>  $options
     */
    public function __construct(
        public array $map,
        public array $categories,
        public array $spots,
        public array $facilities,
        public array $options,
    ) {}

    public static function fromModel(VisitorMap $visitorMap): self
    {
        $presenter = $visitorMap->presenter();
        $viewbox = $visitorMap->getViewboxRect();

        return new self(
            map: [
                'id' => $visitorMap->id,
                'festival_edition_id' => $visitorMap->festival_edition_id,
                'festival_edition_name' => $visitorMap->festivalEdition?->name,
                'title' => $visitorMap->title,
                'subtitle' => $visitorMap->subtitle,
                'status' => ($visitorMap->status ?? VisitorMapStatus::Draft)->value,
                'status_label' => $presenter->statusLabel(),
                'layout_template' => ($visitorMap->layout_template ?? VisitorMapLayoutTemplate::TwoSideSplit)->value,
                'paper_size' => ($visitorMap->paper_size ?? VisitorMapPaperSize::A3)->value,
                'theme_style' => ($visitorMap->theme_style ?? VisitorMapThemeStyle::ShukubaEdo)->value,
                'theme_bg_color' => $visitorMap->theme_bg_color ?: '#F9F2E2',
                'base_map_source' => ($visitorMap->base_map_source ?? VisitorBaseMapSource::Builtin)->value,
                'north_base_map_url' => $presenter->northBaseMapUrl(),
                'south_base_map_url' => $presenter->southBaseMapUrl(),
                'north_emblem_url' => $presenter->northEmblemUrl(),
                'south_emblem_url' => $presenter->southEmblemUrl(),
                'has_custom_north_base_map' => ! empty($visitorMap->custom_base_map_path),
                'has_custom_south_base_map' => ! empty($visitorMap->custom_south_base_map_path),
                'has_custom_north_emblem' => ! empty($visitorMap->north_emblem_path),
                'has_custom_south_emblem' => ! empty($visitorMap->south_emblem_path),
                'canvas_viewbox' => $visitorMap->canvas_viewbox ?: '0 0 960 330',
                'viewbox' => $viewbox,
                'show_legend' => (bool) $visitorMap->show_legend,
                'footer_note' => $visitorMap->footer_note,
                'credit_text' => $visitorMap->credit_text,
            ],
            categories: $visitorMap->categories->map(static function (VisitorMapCategory $cat): array {
                return [
                    'id' => $cat->id,
                    'code' => $cat->code,
                    'name' => $cat->name,
                    'color_hex' => $cat->color_hex,
                    'icon_key' => ($cat->icon_key ?? VisitorCategoryIcon::Store)->value,
                    'icon_emoji' => ($cat->icon_key ?? VisitorCategoryIcon::Store)->emoji(),
                    'display_order' => (int) $cat->display_order,
                    'is_visible_in_legend' => (bool) $cat->is_visible_in_legend,
                ];
            })->values()->all(),
            spots: $visitorMap->spots->map(static function (VisitorMapSpot $spot): array {
                $catColor = $spot->category?->color_hex ?? '#D9532F';
                $catName = $spot->category?->name ?? '未分類';

                return [
                    'id' => $spot->id,
                    'visitor_map_category_id' => $spot->visitor_map_category_id,
                    'category_name' => $catName,
                    'category_color' => $catColor,
                    'map_section' => ($spot->map_section ?? VisitorMapSection::North)->value,
                    'booth_facility_master_id' => $spot->booth_facility_master_id,
                    'site_map_placement_id' => $spot->site_map_placement_id,
                    'pin_number' => (int) $spot->pin_number,
                    'booth_code' => $spot->booth_code,
                    'name' => $spot->name,
                    'sub_category' => $spot->sub_category,
                    'description' => $spot->description,
                    'is_cancelled' => (bool) $spot->is_cancelled,
                    'show_on_map' => (bool) $spot->show_on_map,
                    'show_in_card_list' => (bool) $spot->show_in_card_list,
                    'toilet_type' => $spot->toilet_type?->value,
                    'has_nursing_room' => (bool) $spot->has_nursing_room,
                    'amenity_badges' => $spot->presenter()->cardAmenityBadges(),
                    'pin_x' => $spot->pin_x !== null ? (float) $spot->pin_x : null,
                    'pin_y' => $spot->pin_y !== null ? (float) $spot->pin_y : null,
                    'label_text' => $spot->label_text,
                    'effective_label' => $spot->presenter()->effectiveLabel(),
                    'label_x' => $spot->label_x !== null ? (float) $spot->label_x : null,
                    'label_y' => $spot->label_y !== null ? (float) $spot->label_y : null,
                    'show_leader_line' => (bool) $spot->show_leader_line,
                    'display_order' => (int) $spot->display_order,
                    'notes' => $spot->notes,
                ];
            })->values()->all(),
            facilities: $visitorMap->facilities->map(static function (VisitorMapFacility $facility): array {
                $kind = $facility->facility_kind ?? VisitorFacilityKind::Toilet;

                return [
                    'id' => $facility->id,
                    'map_section' => ($facility->map_section ?? VisitorMapSection::North)->value,
                    'booth_facility_master_id' => $facility->booth_facility_master_id,
                    'site_map_placement_id' => $facility->site_map_placement_id,
                    'facility_kind' => $kind->value,
                    'short_badge' => $kind->shortBadge(),
                    'label' => $facility->label ?: $kind->label(),
                    'pos_x' => (float) $facility->pos_x,
                    'pos_y' => (float) $facility->pos_y,
                    'scale' => (float) $facility->scale,
                    'rotation' => (int) $facility->rotation,
                    'color_hex' => $facility->color_hex ?: $kind->defaultColor(),
                    'show_in_legend' => (bool) $facility->show_in_legend,
                ];
            })->values()->all(),
            options: [
                'sections' => VisitorMapSection::options(),
                'facility_kinds' => array_map(static fn (VisitorFacilityKind $k): array => [
                    'value' => $k->value,
                    'label' => $k->label(),
                    'badge' => $k->shortBadge(),
                    'color' => $k->defaultColor(),
                ], VisitorFacilityKind::cases()),
                'category_icons' => VisitorCategoryIcon::options(),
                'layout_templates' => VisitorMapLayoutTemplate::options(),
                'paper_sizes' => VisitorMapPaperSize::options(),
                'theme_styles' => VisitorMapThemeStyle::options(),
                'statuses' => VisitorMapStatus::options(),
                'spot_amenities' => [
                    'free_toilet' => [
                        'icon_text' => VisitorSpotToiletType::Free->cardIconText(),
                        'label' => VisitorSpotToiletType::Free->label(),
                        'color_hex' => VisitorSpotToiletType::Free->colorHex(),
                    ],
                    'paid_toilet' => [
                        'icon_text' => VisitorSpotToiletType::Paid->cardIconText(),
                        'label' => VisitorSpotToiletType::Paid->label(),
                        'color_hex' => VisitorSpotToiletType::Paid->colorHex(),
                    ],
                    'nursing_room' => [
                        'icon_text' => VisitorFacilityKind::Nursing->cardIconText(),
                        'label' => VisitorFacilityKind::Nursing->label(),
                        'color_hex' => VisitorFacilityKind::Nursing->defaultColor(),
                    ],
                ],
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'map' => $this->map,
            'categories' => $this->categories,
            'spots' => $this->spots,
            'facilities' => $this->facilities,
            'options' => $this->options,
        ];
    }
}
