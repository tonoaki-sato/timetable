<?php

namespace App\Services\SiteMap;

use App\Enums\SiteMapPlacementColor;
use App\Enums\SiteMapShape;
use App\Enums\SiteMapType;
use App\Models\BoothFacilityMaster;
use App\Models\SiteMap;
use App\Models\SiteMapCallout;
use App\Models\SiteMapPlacement;
use App\Presenters\SiteMapPlacementPresenter;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Repositories\Contracts\SiteMapCalloutRepositoryInterface;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SiteMapBoothPlacementService
{
    public function __construct(
        protected SiteMapPlacementRepositoryInterface $placementRepository,
        protected BoothFacilityMasterRepositoryInterface $masterRepository,
        protected SiteMapCalloutRepositoryInterface $calloutRepository,
    ) {}

    /**
     * 図面の配置オブジェクト・吹き出し一覧（APIレスポンス形式）を取得
     *
     * @return array{site_map_id: int, placements: list<array<string, mixed>>, callouts: list<array<string, mixed>>}
     */
    public function getPlacements(SiteMap $siteMap): array
    {
        $this->assertBoothFacilityMap($siteMap);
        $placements = $this->placementRepository->getForSiteMap($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);

        return [
            'site_map_id' => (int) $siteMap->id,
            'placements' => $placements
                ->map(static fn (SiteMapPlacement $p): array => $p->presenter()->toApiArray())
                ->values()
                ->all(),
            'callouts' => $callouts
                ->map(static fn (SiteMapCallout $c): array => $c->presenter()->toApiArray())
                ->values()
                ->all(),
        ];
    }

    /**
     * ブース・設備マスターを図面へ新規配置
     *
     * @param  array<string, mixed>  $data
     */
    public function place(SiteMap $siteMap, array $data, ?int $userId = null): SiteMapPlacement
    {
        $this->assertBoothFacilityMap($siteMap);
        $masterId = (int) $data['booth_facility_master_id'];
        $master = $this->masterRepository->findWithRelations($masterId);

        if (! $master instanceof BoothFacilityMaster) {
            throw new DomainException('指定されたブース・設備マスターが存在しません。');
        }

        if ((int) $master->festival_edition_id !== (int) $siteMap->festival_edition_id) {
            throw new DomainException('指定されたブース・設備マスターはこの図面の開催年次に属していません。');
        }

        if ($this->placementRepository->existsForSiteMapAndMaster((int) $siteMap->id, (int) $master->id)) {
            throw new DomainException('このブース・設備マスターは既にこの図面に配置されています。');
        }

        $category = $master->categoryEnum();
        $isPictogram = $category?->isPictogramSymbol() ?? false;
        $code = isset($data['code']) && trim((string) $data['code']) !== ''
            ? strtoupper(trim((string) $data['code']))
            : null;
        $isTextLocked = $isPictogram
            || ($master->isBooth() && SiteMapPlacementPresenter::isStreetBoothCode($code));

        $shape = $isPictogram
            ? $category->defaultShape($master->boothTypeEnum())
            : (isset($data['shape']) && $data['shape'] !== ''
                ? SiteMapShape::from((string) $data['shape'])
                : ($category?->defaultShape($master->boothTypeEnum()) ?? SiteMapShape::BoothWithTent));

        $width = isset($data['width']) ? (float) $data['width'] : $shape->defaultWidthPt();
        $height = isset($data['height']) ? (float) $data['height'] : $shape->defaultHeightPt();
        $rotation = $shape->isRotatable() ? (int) ($data['rotation'] ?? 0) : 0;
        $labelOverride = ! $isTextLocked && isset($data['label_override']) && trim((string) $data['label_override']) !== ''
            ? trim((string) $data['label_override'])
            : null;

        $colorOverride = $shape->isPictogram()
            ? null
            : SiteMapPlacementColor::normalizeOverride(isset($data['color_override']) ? (string) $data['color_override'] : null);

        return DB::transaction(function () use ($siteMap, $master, $code, $shape, $colorOverride, $labelOverride, $data, $width, $height, $rotation, $userId): SiteMapPlacement {
            $placement = new SiteMapPlacement([
                'site_map_id' => $siteMap->id,
                'booth_facility_master_id' => $master->id,
                'code' => $code,
                'shape' => $shape,
                'color_override' => $colorOverride,
                'label_override' => $labelOverride,
                'font_size' => isset($data['font_size']) && $data['font_size'] !== '' ? (float) $data['font_size'] : null,
                'pos_x' => (float) ($data['pos_x'] ?? 0),
                'pos_y' => (float) ($data['pos_y'] ?? 0),
                'width' => $width,
                'height' => $height,
                'rotation' => $rotation,
                'is_rotation_locked' => (bool) ($data['is_rotation_locked'] ?? false),
                'show_hygiene_circle' => $shape->hasHygieneCircle()
                    ? (bool) ($data['show_hygiene_circle'] ?? true)
                    : false,
                'arc_start_angle' => (int) ($data['arc_start_angle'] ?? 0),
                'arc_end_angle' => (int) ($data['arc_end_angle'] ?? 360),
            ]);

            $saved = $this->placementRepository->save($placement);
            $this->touchUpdatedBy($siteMap, $userId);

            return $saved;
        });
    }

    /**
     * 配置オブジェクトの位置・サイズ・形状・ラベル上書きを更新
     *
     * @param  array<string, mixed>  $data
     */
    public function update(SiteMap $siteMap, SiteMapPlacement $placement, array $data, ?int $userId = null): SiteMapPlacement
    {
        $this->assertBoothFacilityMap($siteMap);
        if ((int) $placement->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定された配置オブジェクトはこの図面に属していません。');
        }

        $placement->loadMissing([
            'siteMap',
            'boothFacilityMaster.area',
            'boothFacilityMaster.vendor',
            'boothFacilityMaster.festivalEdition',
        ]);

        $master = $placement->boothFacilityMaster;
        $category = $master?->categoryEnum();
        $isPictogram = $category?->isPictogramSymbol() ?? false;

        if (array_key_exists('code', $data)) {
            $trimmedCode = trim((string) ($data['code'] ?? ''));
            $placement->code = $trimmedCode !== '' ? strtoupper($trimmedCode) : null;
        }

        $isTextLocked = $placement->presenter()->isDisplayTextLocked();

        if (! $isPictogram && isset($data['shape']) && $data['shape'] !== '') {
            $nextShape = SiteMapShape::from((string) $data['shape']);
            if (! $nextShape->isPictogram()) {
                $placement->shape = $nextShape;
            }
        } elseif ($isPictogram && $category !== null) {
            $placement->shape = $category->defaultShape($master->boothTypeEnum());
        }

        if ($isTextLocked) {
            $placement->label_override = null;
        } elseif (array_key_exists('label_override', $data)) {
            $trimmed = trim((string) ($data['label_override'] ?? ''));
            $placement->label_override = $trimmed !== '' ? $trimmed : null;
        }

        if (array_key_exists('font_size', $data)) {
            $placement->font_size = $data['font_size'] !== null && $data['font_size'] !== ''
                ? (float) $data['font_size']
                : null;
        }

        foreach (['pos_x', 'pos_y', 'width', 'height'] as $floatKey) {
            if (array_key_exists($floatKey, $data) && $data[$floatKey] !== null) {
                $placement->{$floatKey} = (float) $data[$floatKey];
            }
        }

        $effectiveShape = $placement->presenter()->effectiveShape();
        if ($effectiveShape->isPictogram()) {
            $placement->color_override = null;
        } elseif (array_key_exists('color_override', $data)) {
            $placement->color_override = SiteMapPlacementColor::normalizeOverride(
                $data['color_override'] !== null ? (string) $data['color_override'] : null
            );
        }

        if (array_key_exists('rotation', $data) && $data['rotation'] !== null) {
            $placement->rotation = $effectiveShape->isRotatable() ? (int) $data['rotation'] : 0;
        } elseif (! $effectiveShape->isRotatable()) {
            $placement->rotation = 0;
        }

        if (array_key_exists('is_rotation_locked', $data)) {
            $placement->is_rotation_locked = (bool) $data['is_rotation_locked'];
        }

        if (array_key_exists('show_hygiene_circle', $data)) {
            $placement->show_hygiene_circle = $effectiveShape->hasHygieneCircle() && (bool) $data['show_hygiene_circle'];
        }

        foreach (['arc_start_angle', 'arc_end_angle'] as $angleKey) {
            if (array_key_exists($angleKey, $data) && $data[$angleKey] !== null) {
                $placement->{$angleKey} = (int) $data[$angleKey];
            }
        }

        return DB::transaction(function () use ($siteMap, $placement, $userId): SiteMapPlacement {
            $saved = $this->placementRepository->save($placement);
            $this->calloutRepository->syncAnchorByTargetPlacement($saved);
            $this->touchUpdatedBy($siteMap, $userId);

            return $saved;
        });
    }

    /**
     * 複数配置オブジェクトの幾何属性を一括更新
     *
     * @param  list<array<string, mixed>>  $items
     * @return Collection<int, SiteMapPlacement>
     */
    public function bulkUpdate(SiteMap $siteMap, array $items, ?int $userId = null): Collection
    {
        $this->assertBoothFacilityMap($siteMap);

        return DB::transaction(function () use ($siteMap, $items, $userId): Collection {
            $ids = array_values(array_unique(array_filter(array_map(
                static fn (array $item): int => (int) ($item['id'] ?? 0),
                $items
            ))));

            if ($ids === []) {
                return new Collection;
            }

            $placements = $this->placementRepository
                ->findByIds($siteMap, $ids)
                ->load([
                    'siteMap',
                    'boothFacilityMaster.area',
                    'boothFacilityMaster.vendor',
                    'boothFacilityMaster.festivalEdition',
                ])
                ->keyBy('id');

            $updated = [];
            foreach ($items as $item) {
                $id = (int) ($item['id'] ?? 0);
                /** @var SiteMapPlacement|null $placement */
                $placement = $placements->get($id);
                if ($placement === null) {
                    continue;
                }

                $effectiveShape = $placement->presenter()->effectiveShape();

                if ($effectiveShape->isPictogram()) {
                    $placement->color_override = null;
                } elseif (array_key_exists('color_override', $item)) {
                    $placement->color_override = SiteMapPlacementColor::normalizeOverride(
                        $item['color_override'] !== null ? (string) $item['color_override'] : null
                    );
                }

                foreach (['pos_x', 'pos_y', 'width', 'height'] as $floatKey) {
                    if (array_key_exists($floatKey, $item) && $item[$floatKey] !== null) {
                        $placement->{$floatKey} = (float) $item[$floatKey];
                    }
                }

                if (array_key_exists('rotation', $item) && $item['rotation'] !== null) {
                    $placement->rotation = $effectiveShape->isRotatable() ? (int) $item['rotation'] : 0;
                }

                foreach (['is_rotation_locked', 'show_hygiene_circle'] as $boolKey) {
                    if (array_key_exists($boolKey, $item)) {
                        $placement->{$boolKey} = $boolKey === 'show_hygiene_circle'
                            ? ($effectiveShape->hasHygieneCircle() && (bool) $item[$boolKey])
                            : (bool) $item[$boolKey];
                    }
                }

                foreach (['arc_start_angle', 'arc_end_angle'] as $angleKey) {
                    if (array_key_exists($angleKey, $item) && $item[$angleKey] !== null) {
                        $placement->{$angleKey} = (int) $item[$angleKey];
                    }
                }

                $this->placementRepository->save($placement, false);
                $this->calloutRepository->syncAnchorByTargetPlacement($placement);
                $updated[] = $placement;
            }

            $this->touchUpdatedBy($siteMap, $userId);

            return new Collection($updated);
        });
    }

    /**
     * 図面の吹き出し一覧（API配列形式）を取得
     *
     * @return list<array<string, mixed>>
     */
    public function getSerializedCallouts(SiteMap $siteMap): array
    {
        return $this->calloutRepository->listForSiteMap($siteMap)
            ->map(static fn (SiteMapCallout $c): array => $c->presenter()->toApiArray())
            ->values()
            ->all();
    }

    public function remove(SiteMap $siteMap, SiteMapPlacement $placement, ?int $userId = null): void
    {
        $this->assertBoothFacilityMap($siteMap);
        if ((int) $placement->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定された配置オブジェクトはこの図面に属していません。');
        }

        DB::transaction(function () use ($siteMap, $placement, $userId): void {
            $this->placementRepository->delete($placement);
            $this->touchUpdatedBy($siteMap, $userId);
        });
    }

    public function clear(SiteMap $siteMap, ?int $userId = null): void
    {
        $this->assertBoothFacilityMap($siteMap);

        DB::transaction(function () use ($siteMap, $userId): void {
            $this->calloutRepository->clearForSiteMap($siteMap);
            $this->placementRepository->clearForSiteMap($siteMap);
            $this->touchUpdatedBy($siteMap, $userId);
        });
    }

    protected function assertBoothFacilityMap(SiteMap $siteMap): void
    {
        if ($siteMap->mapTypeEnum() !== SiteMapType::BoothFacility) {
            throw new DomainException('この図面はブース・設備配置図ではありません。');
        }
    }

    protected function touchUpdatedBy(SiteMap $siteMap, ?int $userId): void
    {
        if ($userId !== null) {
            $siteMap->update(['updated_by' => $userId]);
        } else {
            $siteMap->touch();
        }
    }
}
