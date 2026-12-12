<?php

namespace App\Actions\VisitorMap;

use App\Enums\VisitorMap\VisitorMapStatus;
use App\Models\User;
use App\Models\VisitorMap;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CloneVisitorMapAction
{
    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
    ) {}

    /**
     * マップ設定・カテゴリ・スポット・施設を丸ごと複製（前日確定版バックアップ / 差分テスト用）
     */
    public function execute(VisitorMap $source, ?User $actor = null): VisitorMap
    {
        return DB::transaction(function () use ($source, $actor): VisitorMap {
            $loaded = $this->repository->loadEditorAggregate($source);

            $cloned = $this->repository->createMap([
                'festival_edition_id' => $loaded->festival_edition_id,
                'source_timetable_id' => $loaded->source_timetable_id,
                'title' => $loaded->title.'（複製）',
                'subtitle' => $loaded->subtitle,
                'status' => VisitorMapStatus::Draft->value,
                'layout_template' => $loaded->layout_template?->value ?? 'two_side_split',
                'paper_size' => $loaded->paper_size?->value ?? 'A3',
                'theme_style' => $loaded->theme_style?->value ?? 'shukuba_edo',
                'theme_bg_color' => $loaded->theme_bg_color ?: '#F9F2E2',
                'base_map_source' => $loaded->base_map_source?->value ?? 'builtin',
                'builtin_map_key' => $loaded->builtin_map_key,
                'custom_base_map_path' => $loaded->custom_base_map_path,
                'custom_base_map_mime' => $loaded->custom_base_map_mime,
                'custom_south_base_map_path' => $loaded->custom_south_base_map_path,
                'custom_south_base_map_mime' => $loaded->custom_south_base_map_mime,
                'north_emblem_path' => $loaded->north_emblem_path,
                'south_emblem_path' => $loaded->south_emblem_path,
                'canvas_viewbox' => $loaded->canvas_viewbox ?: '0 0 960 330',
                'show_legend' => (bool) $loaded->show_legend,
                'footer_note' => $loaded->footer_note,
                'credit_text' => $loaded->credit_text,
                'created_by' => $actor?->id,
            ]);

            $categoryIdMap = [];
            foreach ($loaded->categories as $category) {
                $newCat = $this->repository->createCategory($cloned, [
                    'code' => $category->code,
                    'name' => $category->name,
                    'color_hex' => $category->color_hex,
                    'icon_key' => $category->icon_key,
                    'display_order' => $category->display_order,
                    'is_visible_in_legend' => (bool) $category->is_visible_in_legend,
                ]);
                $categoryIdMap[$category->id] = $newCat->id;
            }

            foreach ($loaded->spots as $spot) {
                $this->repository->createSpot($cloned, [
                    'visitor_map_category_id' => $spot->visitor_map_category_id ? ($categoryIdMap[$spot->visitor_map_category_id] ?? null) : null,
                    'map_section' => $spot->map_section,
                    'booth_facility_master_id' => $spot->booth_facility_master_id,
                    'site_map_placement_id' => $spot->site_map_placement_id,
                    'pin_number' => $spot->pin_number,
                    'booth_code' => $spot->booth_code,
                    'name' => $spot->name,
                    'sub_category' => $spot->sub_category,
                    'description' => $spot->description,
                    'is_cancelled' => (bool) $spot->is_cancelled,
                    'show_on_map' => (bool) $spot->show_on_map,
                    'show_in_card_list' => (bool) $spot->show_in_card_list,
                    'pin_x' => $spot->pin_x,
                    'pin_y' => $spot->pin_y,
                    'label_text' => $spot->label_text,
                    'label_x' => $spot->label_x,
                    'label_y' => $spot->label_y,
                    'show_leader_line' => (bool) $spot->show_leader_line,
                    'display_order' => $spot->display_order,
                    'notes' => $spot->notes,
                ]);
            }

            foreach ($loaded->facilities as $facility) {
                $this->repository->createFacility($cloned, [
                    'map_section' => $facility->map_section,
                    'booth_facility_master_id' => $facility->booth_facility_master_id,
                    'site_map_placement_id' => $facility->site_map_placement_id,
                    'facility_kind' => $facility->facility_kind,
                    'label' => $facility->label,
                    'pos_x' => $facility->pos_x,
                    'pos_y' => $facility->pos_y,
                    'scale' => $facility->scale,
                    'rotation' => $facility->rotation,
                    'color_hex' => $facility->color_hex,
                    'show_in_legend' => (bool) $facility->show_in_legend,
                ]);
            }

            return $cloned->refresh();
        });
    }
}
