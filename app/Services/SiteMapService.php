<?php

namespace App\Services;

use App\Actions\SiteMap\ApplyStandardSiteMapPresetAction;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\SiteBaseMap;
use App\Models\SiteMapIconDefinition;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use App\Services\SiteMap\SiteMapPlacementResolver;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class SiteMapService
{
    public function __construct(
        protected SiteMapRepositoryInterface $repository,
        protected ApplyStandardSiteMapPresetAction $applyStandardPresetAction,
        protected SiteMapPlacementResolver $placementResolver,
    ) {}

    /**
     * エディタ画面用の初期データを一括取得する
     *
     * @return array{
     *   siteBaseMap: SiteBaseMap,
     *   availableBaseMaps: Collection<int, SiteBaseMap>,
     *   iconDefinitions: Collection<int, SiteMapIconDefinition>,
     *   auxiliaryIconDefinitions: Collection<int, SiteMapIconDefinition>,
     *   placements: Collection<int, SiteMapPlacement>,
     *   layoutItems: Collection<int, LayoutItem>,
     *   layoutAreas: Collection<int, LayoutArea>,
     *   layoutItemsMeta: array<int, array<string, mixed>>
     * }
     */
    public function getEditorData(Timetable $timetable): array
    {
        $siteBaseMap = $this->repository->resolveBaseMapForTimetable($timetable);
        $availableBaseMaps = $this->repository->getActiveBaseMaps();

        if (! $availableBaseMaps->contains('id', $siteBaseMap->id)) {
            $availableBaseMaps = (new Collection([$siteBaseMap]))->merge($availableBaseMaps);
        }

        $iconDefinitions = $this->repository->getAllIconDefinitions();
        $iconDefsByKey = $iconDefinitions->keyBy('icon_key');

        $auxiliaryIconDefinitions = $iconDefinitions
            ->filter(fn (SiteMapIconDefinition $def): bool => $this->placementResolver->isAuxiliaryShape($def->icon_key, $def))
            ->values();

        $layoutItems = $this->repository->getLayoutItemsForTimetable($timetable);
        $layoutAreas = LayoutArea::query()
            ->where(function ($q) use ($layoutItems): void {
                $q->where('is_active', true);
                $usedAreaIds = $layoutItems->pluck('layout_area_id')->filter()->unique()->values()->all();
                if ($usedAreaIds !== []) {
                    $q->orWhereIn('id', $usedAreaIds);
                }
            })
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $layoutItemsMeta = [];
        $layoutsIndexUrl = route('timetables.layouts.index', $timetable);

        foreach ($layoutItems as $item) {
            $defaults = $this->placementResolver->resolveDefaultsForLayoutItem($item, $iconDefsByKey);
            $presenter = $item->presenter();

            $layoutItemsMeta[$item->id] = [
                'id' => $item->id,
                'code' => (string) $item->code,
                'display_name' => $presenter->displayName(),
                'item_type' => $item->item_type?->value ?? 'booth',
                'area_id' => $item->layout_area_id,
                'area_name' => $item->area?->name ?? '通り',
                'category' => $item->category,
                'category_label' => $presenter->typeLabel(),
                'category_icon' => $presenter->typeIcon(),
                'category_badge' => $presenter->typeBadgeClasses(),
                'booth_type' => $item->booth_type,
                'booth_type_label' => $item->boothType()?->label() ?? '—',
                'booth_units' => (float) ($item->booth_units ?? 1.0),
                'vendor_name' => $item->vendor?->name,
                'location_description' => $item->location_description,
                'notes' => $item->notes,
                'fire_usage_type' => (string) ($item->fire_usage_type ?? 'none'),
                'is_own_storefront' => (bool) $item->is_own_storefront,
                'has_in_store_handwash' => (bool) $item->has_in_store_handwash,
                'extinguisher_code' => $item->extinguisherAllocation?->extinguisher_code,
                'consultation_memo' => $item->gozaApplication?->consultation_memo,
                'default_shape_type' => $defaults['shape_type'],
                'default_color_theme' => $defaults['color_theme'],
                'default_display_text' => $defaults['display_text'],
                'default_width' => $defaults['width'],
                'default_height' => $defaults['height'],
                'is_display_text_locked' => $defaults['is_display_text_locked'],
                'is_hygiene_target' => $defaults['is_hygiene_target'],
                'is_pictogram' => $item->isFacility() && ($item->facilityType()?->isPictogramSymbol() ?? false),
                'edit_url' => $layoutsIndexUrl.'?search='.urlencode((string) $item->code),
            ];
        }

        return [
            'siteBaseMap' => $siteBaseMap,
            'availableBaseMaps' => $availableBaseMaps,
            'iconDefinitions' => $iconDefinitions,
            'auxiliaryIconDefinitions' => $auxiliaryIconDefinitions,
            'placements' => $this->repository->getPlacements($timetable, $siteBaseMap),
            'layoutItems' => $layoutItems,
            'layoutAreas' => $layoutAreas,
            'layoutItemsMeta' => $layoutItemsMeta,
        ];
    }

    /**
     * 運行情報で使用する白地図マスターを取得する
     */
    public function getActiveBaseMap(Timetable $timetable): SiteBaseMap
    {
        return $this->repository->findBaseMapForTimetableOrFail($timetable);
    }

    /**
     * ID指定で白地図マスターを取得し、運行情報の使用白地図を切り替える
     */
    public function switchTimetableBaseMapById(Timetable $timetable, int $siteBaseMapId): SiteBaseMap
    {
        $siteBaseMap = $this->repository->findBaseMapById($siteBaseMapId);
        if (! $siteBaseMap) {
            throw (new ModelNotFoundException)->setModel(SiteBaseMap::class, [$siteBaseMapId]);
        }

        return $this->switchTimetableBaseMap($timetable, $siteBaseMap);
    }

    /**
     * 運行情報で使用する白地図マスターを切り替える
     */
    public function switchTimetableBaseMap(Timetable $timetable, SiteBaseMap $siteBaseMap): SiteBaseMap
    {
        if (! $siteBaseMap->is_active && $timetable->site_base_map_id !== $siteBaseMap->id) {
            throw new \DomainException('無効化された白地図マスターは選択できません。');
        }

        $timetable->update([
            'site_base_map_id' => $siteBaseMap->id,
        ]);

        return $siteBaseMap;
    }

    /**
     * 運行情報・白地図の配置一覧を取得する
     *
     * @return Collection<int, SiteMapPlacement>
     */
    public function getPlacements(Timetable $timetable, SiteBaseMap $siteBaseMap): Collection
    {
        return $this->repository->getPlacements($timetable, $siteBaseMap);
    }

    /**
     * 新規配置を作成する (台帳クリック配置・D&D配置・補助図形複製)
     *
     * @param  array<string, mixed>  $data
     */
    public function createPlacement(Timetable $timetable, SiteBaseMap $siteBaseMap, array $data): SiteMapPlacement
    {
        $layoutItemId = ! empty($data['layout_item_id']) ? (int) $data['layout_item_id'] : null;

        if ($layoutItemId !== null) {
            $layoutItem = LayoutItem::with(['vendor', 'area'])->findOrFail($layoutItemId);
            $preferredShape = ! empty($data['shape_type']) ? (string) $data['shape_type'] : null;
            $defaults = $this->placementResolver->resolveDefaultsForLayoutItem($layoutItem, null, $preferredShape);

            $shapeType = $defaults['shape_type'];
            $colorTheme = $defaults['color_theme'];
            $displayText = $defaults['is_display_text_locked']
                ? $defaults['display_text']
                : (trim((string) ($data['display_text'] ?? '')) !== '' ? (string) $data['display_text'] : $defaults['display_text']);
            $width = (float) ($data['width'] ?? $defaults['width']);
            $height = (float) ($data['height'] ?? $defaults['height']);
            $zIndex = (int) ($data['z_index'] ?? $defaults['z_index']);
            $showHygieneCircle = (bool) ($data['show_hygiene_circle'] ?? $defaults['show_hygiene_circle']);
        } else {
            $shapeType = (string) ($data['shape_type'] ?? 'area_note');
            $iconDef = $this->repository->findIconDefinitionByKey($shapeType);

            $width = (float) ($data['width'] ?? ($iconDef ? (float) $iconDef->default_width : 80.0));
            $height = (float) ($data['height'] ?? ($iconDef ? (float) $iconDef->default_height : 14.0));
            $colorTheme = (string) ($data['color_theme'] ?? ($iconDef?->default_color ?: 'black'));
            $displayText = $this->resolveDefaultDisplayText($shapeType, $data['display_text'] ?? null);
            $zIndex = (int) ($data['z_index'] ?? $this->placementResolver->resolveZIndex($shapeType));
            $showHygieneCircle = (bool) ($data['show_hygiene_circle'] ?? ($iconDef?->has_hygiene_circle ?? false));
        }

        $placement = new SiteMapPlacement([
            'timetable_id' => $timetable->id,
            'site_base_map_id' => $siteBaseMap->id,
            'layout_item_id' => $layoutItemId,
            'shape_type' => $shapeType,
            'display_text' => $displayText,
            'font_size' => isset($data['font_size']) ? (float) $data['font_size'] : null,
            'color_theme' => $colorTheme,
            'pos_x' => (float) ($data['pos_x'] ?? 0.0),
            'pos_y' => (float) ($data['pos_y'] ?? 0.0),
            'width' => $width,
            'height' => $height,
            'rotation' => (int) ($data['rotation'] ?? 0),
            'is_rotation_locked' => (bool) ($data['is_rotation_locked'] ?? false),
            'show_hygiene_circle' => $showHygieneCircle,
            'arc_start_angle' => (int) ($data['arc_start_angle'] ?? 0),
            'arc_end_angle' => (int) ($data['arc_end_angle'] ?? 360),
            'z_index' => $zIndex,
            'notes' => $data['notes'] ?? null,
        ]);

        return $this->repository->savePlacement($placement);
    }

    /**
     * 配置の位置・寸法・回転・属性を更新する
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePlacementGeometry(SiteMapPlacement $placement, array $data, bool $withRelations = true): SiteMapPlacement
    {
        if ($placement->layout_item_id !== null) {
            $placement->loadMissing('layoutItem.vendor');
        }

        if (isset($data['shape_type']) && $data['shape_type'] !== '' && $data['shape_type'] !== $placement->shape_type) {
            $newShape = (string) $data['shape_type'];
            $newIconDef = $this->repository->findIconDefinitionByKey($newShape);
            $placement->shape_type = $newShape;

            if (! isset($data['width']) && $newIconDef) {
                $placement->width = (float) $newIconDef->default_width;
            }
            if (! isset($data['height']) && $newIconDef) {
                $placement->height = (float) $newIconDef->default_height;
            }
            if (! isset($data['z_index'])) {
                $placement->z_index = $this->placementResolver->resolveZIndex($newShape);
            }
        }

        if (isset($data['pos_x'])) {
            $placement->pos_x = (float) $data['pos_x'];
        }
        if (isset($data['pos_y'])) {
            $placement->pos_y = (float) $data['pos_y'];
        }
        if (isset($data['width'])) {
            $placement->width = (float) $data['width'];
        }
        if (isset($data['height'])) {
            $placement->height = (float) $data['height'];
        }
        if (isset($data['rotation'])) {
            $placement->rotation = (int) $data['rotation'];
        }
        if (isset($data['is_rotation_locked'])) {
            $placement->is_rotation_locked = (bool) $data['is_rotation_locked'];
        }
        if (array_key_exists('font_size', $data)) {
            $placement->font_size = $data['font_size'] !== null ? (float) $data['font_size'] : null;
        }
        if (isset($data['show_hygiene_circle'])) {
            $placement->show_hygiene_circle = (bool) $data['show_hygiene_circle'];
        }
        if (isset($data['arc_start_angle'])) {
            $placement->arc_start_angle = (int) $data['arc_start_angle'];
        }
        if (isset($data['arc_end_angle'])) {
            $placement->arc_end_angle = (int) $data['arc_end_angle'];
        }
        if (isset($data['z_index'])) {
            $placement->z_index = (int) $data['z_index'];
        }
        if (array_key_exists('notes', $data)) {
            $placement->notes = $data['notes'];
        }

        if ($placement->layoutItem !== null) {
            // 台帳連動ノードは区分色およびロック対象のコードを台帳と完全一致させる
            $placement->color_theme = $this->placementResolver->resolveColorTheme($placement->layoutItem);
            if ($this->placementResolver->isDisplayTextLocked($placement->layoutItem)) {
                $placement->display_text = $this->placementResolver->resolveDefaultDisplayText($placement->layoutItem);
            } elseif (array_key_exists('display_text', $data)) {
                $placement->display_text = (string) ($data['display_text'] ?? '');
            }
        } else {
            if (array_key_exists('display_text', $data)) {
                $placement->display_text = (string) ($data['display_text'] ?? '');
            }
            if (isset($data['color_theme'])) {
                $placement->color_theme = (string) $data['color_theme'];
            }
        }

        return $this->repository->savePlacement($placement, $withRelations);
    }

    /**
     * 複数配置ノードを一括更新する (一括整列・複数移動・一括カラー変更用)
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, SiteMapPlacement>
     */
    public function bulkUpdatePlacements(Timetable $timetable, SiteBaseMap $siteBaseMap, array $items): Collection
    {
        $ids = collect($items)->pluck('id')->filter()->map(static fn (mixed $id): int => (int) $id)->unique()->values()->all();
        $existingMap = $this->repository->findPlacementsByIds($timetable, $siteBaseMap, $ids)->keyBy('id');

        DB::transaction(function () use ($items, $existingMap): void {
            foreach ($items as $itemData) {
                $id = (int) ($itemData['id'] ?? 0);
                /** @var SiteMapPlacement|null $placement */
                $placement = $existingMap->get($id);
                if (! $placement) {
                    continue;
                }
                $this->updatePlacementGeometry($placement, $itemData, false);
            }
        });

        return $this->repository->getPlacements($timetable, $siteBaseMap);
    }

    /**
     * 配置を削除する
     */
    public function deletePlacement(SiteMapPlacement $placement): bool
    {
        return $this->repository->deletePlacement($placement);
    }

    /**
     * 白地図上の全配置オブジェクトを一括削除（クリア）する
     */
    public function clearPlacements(Timetable $timetable, SiteBaseMap $siteBaseMap): bool
    {
        return $this->repository->clearPlacements($timetable, $siteBaseMap);
    }

    /**
     * 白地図上の配置を添付PDFの見本配置状態へ復元する
     *
     * @return Collection<int, SiteMapPlacement>
     */
    public function resetToStandardPreset(Timetable $timetable, SiteBaseMap $siteBaseMap): Collection
    {
        $this->applyStandardPresetAction->execute($timetable, $siteBaseMap);

        return $this->repository->getPlacements($timetable, $siteBaseMap);
    }

    /**
     * シンボル種別に応じたコンパクトな初期テキストを決定
     */
    protected function resolveDefaultDisplayText(string $shapeType, ?string $givenText): string
    {
        if ($givenText !== null && $givenText !== '') {
            return $givenText;
        }

        return match ($shapeType) {
            'booth_with_tent', 'booth_standard' => 'x00',
            'tent_2x15_horiz', 'tent_2x15_vert' => 'テント',
            'tent_3m' => '3M',
            'tent_1x15_vert' => '本陣',
            'kitchen_car' => 'ｷｯﾁﾝｶｰ',
            'free_area' => 'フリー',
            'water_supply' => '水',
            'toilet_paid' => '100円トイレ',
            'toilet_free' => 'トイレ',
            'nursing_room' => '授乳室',
            'area_note' => '注記テキスト',
            default => '',
        };
    }
}
