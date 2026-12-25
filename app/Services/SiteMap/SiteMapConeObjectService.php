<?php

namespace App\Services\SiteMap;

use App\Enums\BarricadeType;
use App\Enums\ConeBarStyle;
use App\Enums\ConeColor;
use App\Enums\SiteMapType;
use App\Models\SiteMap;
use App\Models\SiteMapBarricade;
use App\Models\SiteMapCallout;
use App\Models\SiteMapCone;
use App\Models\SiteMapConeBar;
use App\Repositories\Contracts\SiteMapCalloutRepositoryInterface;
use App\Repositories\Contracts\SiteMapConeRepositoryInterface;
use App\Services\SiteMap\Handlers\SiteMapConeHandler;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SiteMapConeObjectService
{
    public function __construct(
        protected SiteMapConeRepositoryInterface $repository,
        protected SiteMapCalloutRepositoryInterface $calloutRepository,
        protected SiteMapConeHandler $handler,
        protected SiteMapConeEquipmentPaletteResolver $paletteResolver,
        protected SiteMapConeEquipmentSyncService $equipmentSyncService,
    ) {}

    /**
     * カラーコーン配置図の全オブジェクトおよび集計サマリーを取得
     *
     * @return array<string, mixed>
     */
    public function getMapData(SiteMap $siteMap): array
    {
        $this->assertConeMap($siteMap);
        $cones = $this->repository->getCones($siteMap);
        $bars = $this->repository->getBars($siteMap);
        $barricades = $this->repository->getBarricades($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);
        $summary = $this->handler->buildSummary($cones, $bars, $barricades, $callouts);

        return [
            'cones' => $cones->values()->all(),
            'bars' => $bars->values()->all(),
            'barricades' => $barricades->values()->all(),
            'callouts' => $callouts->map(static fn (SiteMapCallout $c): array => $c->presenter()->toApiArray())->values()->all(),
            'summary' => $summary->toArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getSummaryArray(SiteMap $siteMap): array
    {
        $cones = $this->repository->getCones($siteMap);
        $bars = $this->repository->getBars($siteMap);
        $barricades = $this->repository->getBarricades($siteMap);
        $callouts = $this->calloutRepository->listForSiteMap($siteMap);

        return $this->handler->buildSummary($cones, $bars, $barricades, $callouts)->toArray();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCone(SiteMap $siteMap, array $data, ?int $userId = null): SiteMapCone
    {
        $this->assertConeMap($siteMap);

        return DB::transaction(function () use ($siteMap, $data, $userId): SiteMapCone {
            $equipmentId = $this->paletteResolver->resolveConeEquipmentId(
                isset($data['equipment_id']) ? (int) $data['equipment_id'] : null
            );
            $weightEquipmentId = $this->paletteResolver->resolveWeightEquipmentId(
                isset($data['weight_equipment_id']) ? (int) $data['weight_equipment_id'] : null
            );

            $cone = new SiteMapCone([
                'site_map_id' => $siteMap->id,
                'equipment_id' => $equipmentId,
                'weight_equipment_id' => $weightEquipmentId,
                'pos_x' => round((float) $data['pos_x'], 2),
                'pos_y' => round((float) $data['pos_y'], 2),
                'color' => (string) ($data['color'] ?? ConeColor::Red->value),
                'label' => $data['label'] ?? null,
                'group_key' => $data['group_key'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $saved = $this->repository->saveCone($cone);
            $this->syncAfterMutation($siteMap, $userId);

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCone(SiteMap $siteMap, SiteMapCone $cone, array $data, ?int $userId = null): SiteMapCone
    {
        $this->assertConeMap($siteMap);
        if ((int) $cone->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定されたカラーコーンはこの図面に属していません。');
        }

        return DB::transaction(function () use ($siteMap, $cone, $data, $userId): SiteMapCone {
            $saved = $this->applyConeUpdate($cone, $data);
            $this->syncAfterMutation($siteMap, $userId);

            return $saved;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, SiteMapCone>
     */
    public function bulkUpdateCones(SiteMap $siteMap, array $items, ?int $userId = null): Collection
    {
        $this->assertConeMap($siteMap);

        return DB::transaction(function () use ($siteMap, $items, $userId): Collection {
            $ids = collect($items)->pluck('id')->filter()->map(static fn (mixed $id): int => (int) $id)->unique()->values()->all();
            $existingMap = $this->repository->findConesByIds($siteMap, $ids)->keyBy('id');

            foreach ($items as $itemData) {
                $id = (int) ($itemData['id'] ?? 0);
                /** @var SiteMapCone|null $cone */
                $cone = $existingMap->get($id);
                if (! $cone) {
                    continue;
                }
                $this->applyConeUpdate($cone, $itemData);
            }

            $this->syncAfterMutation($siteMap, $userId);

            return $this->repository->getCones($siteMap);
        });
    }

    /**
     * @return array{deleted_bar_ids: array<int, int>}
     */
    public function deleteCone(SiteMap $siteMap, SiteMapCone $cone, ?int $userId = null): array
    {
        $this->assertConeMap($siteMap);
        if ((int) $cone->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定されたカラーコーンはこの図面に属していません。');
        }

        return DB::transaction(function () use ($siteMap, $cone, $userId): array {
            $connectedBars = $this->repository->getBarsForCone($cone);
            $deletedBarIds = $connectedBars->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
            $extraIds = array_values(array_filter(array_merge(
                [(int) $cone->equipment_id, (int) ($cone->weight_equipment_id ?? 0)],
                $connectedBars->pluck('equipment_id')->map(static fn (mixed $id): int => (int) $id)->all()
            )));

            $this->repository->deleteBarsForCone($cone);
            $this->repository->deleteCone($cone);
            $this->syncAfterMutation($siteMap, $userId, $extraIds);

            return [
                'deleted_bar_ids' => $deletedBarIds,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBar(SiteMap $siteMap, array $data, ?int $userId = null): SiteMapConeBar
    {
        $this->assertConeMap($siteMap);

        $startId = (int) ($data['start_cone_id'] ?? 0);
        $endId = (int) ($data['end_cone_id'] ?? 0);

        if ($startId <= 0 || $endId <= 0 || $startId === $endId) {
            throw new DomainException('コーンバーは異なる2個のカラーコーン間にのみ連結できます。');
        }

        $startCone = $this->repository->findConeById($siteMap, $startId);
        $endCone = $this->repository->findConeById($siteMap, $endId);

        if (! $startCone || ! $endCone) {
            throw new DomainException('指定されたカラーコーンがこの図面上に存在しません。');
        }

        $existingBars = $this->repository->getBars($siteMap);
        foreach ($existingBars as $existing) {
            $pairMatches = ($existing->start_cone_id === $startId && $existing->end_cone_id === $endId)
                || ($existing->start_cone_id === $endId && $existing->end_cone_id === $startId);
            if ($pairMatches) {
                throw new DomainException('この2個のカラーコーンは既にコーンバーで連結されています。');
            }
        }

        if ($this->areConesConnected($existingBars, $startId, $endId)) {
            throw new DomainException('ループ連結はできません（連結バー本数はカラーコーン個数−1本までとなります）。');
        }

        return DB::transaction(function () use ($siteMap, $data, $startId, $endId, $startCone, $endCone, $userId): SiteMapConeBar {
            $equipmentId = $this->paletteResolver->resolveBarEquipmentId(
                isset($data['equipment_id']) ? (int) $data['equipment_id'] : null
            );

            $bar = new SiteMapConeBar([
                'site_map_id' => $siteMap->id,
                'equipment_id' => $equipmentId,
                'start_cone_id' => $startId,
                'end_cone_id' => $endId,
                'bar_style' => (string) ($data['bar_style'] ?? ConeBarStyle::YellowBlack->value),
                'group_key' => $data['group_key'] ?? ($startCone->group_key ?: $endCone->group_key),
                'notes' => $data['notes'] ?? null,
            ]);

            $saved = $this->repository->saveBar($bar);
            $this->syncAfterMutation($siteMap, $userId);

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBar(SiteMap $siteMap, SiteMapConeBar $bar, array $data, ?int $userId = null): SiteMapConeBar
    {
        $this->assertConeMap($siteMap);
        if ((int) $bar->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定されたコーンバーはこの図面に属していません。');
        }

        return DB::transaction(function () use ($siteMap, $bar, $data, $userId): SiteMapConeBar {
            if (isset($data['bar_style'])) {
                $bar->bar_style = (string) $data['bar_style'];
            }
            if (array_key_exists('notes', $data)) {
                $bar->notes = $data['notes'];
            }

            $saved = $this->repository->saveBar($bar);
            $this->syncAfterMutation($siteMap, $userId);

            return $saved;
        });
    }

    public function deleteBar(SiteMap $siteMap, SiteMapConeBar $bar, ?int $userId = null): void
    {
        $this->assertConeMap($siteMap);
        if ((int) $bar->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定されたコーンバーはこの図面に属していません。');
        }

        DB::transaction(function () use ($siteMap, $bar, $userId): void {
            $extraIds = [(int) $bar->equipment_id];
            $this->repository->deleteBar($bar);
            $this->syncAfterMutation($siteMap, $userId, $extraIds);
        });
    }

    /**
     * 始点〜終点間に複数カラーコーン＋連結コーンバーを一括生成（2mピッチ）
     *
     * @param  array<string, mixed>  $data
     * @return array{cones: array<int, SiteMapCone>, bars: array<int, SiteMapConeBar>}
     */
    public function createConeLine(SiteMap $siteMap, array $data, ?int $userId = null): array
    {
        $this->assertConeMap($siteMap);
        $siteMap->loadMissing('siteBaseMap');
        $scaleRatio = max(0.1, (float) ($siteMap->siteBaseMap?->scale_ratio ?? 7.0866));

        $startX = (float) $data['start_x'];
        $startY = (float) $data['start_y'];
        $endX = (float) $data['end_x'];
        $endY = (float) $data['end_y'];
        $color = (string) ($data['color'] ?? ConeColor::Red->value);
        $barStyle = (string) ($data['bar_style'] ?? ConeBarStyle::YellowBlack->value);
        $pitchMode = (string) ($data['pitch_mode'] ?? 'even_max_2m');
        $labelPrefix = isset($data['label_prefix']) && trim((string) $data['label_prefix']) !== ''
            ? trim((string) $data['label_prefix'])
            : null;
        $startConeId = isset($data['start_cone_id']) && $data['start_cone_id'] !== null
            ? (int) $data['start_cone_id']
            : null;

        $existingStartCone = null;
        if ($startConeId !== null) {
            $existingStartCone = $this->repository->findConeById($siteMap, $startConeId);
            if (! $existingStartCone) {
                throw new DomainException('延長元のカラーコーンが存在しません。');
            }
            $startX = (float) $existingStartCone->pos_x;
            $startY = (float) $existingStartCone->pos_y;
        }

        $dx = $endX - $startX;
        $dy = $endY - $startY;
        $distPt = hypot($dx, $dy);
        $distM = $distPt / $scaleRatio;
        $barLenPt = 2.0 * $scaleRatio;

        if ($distPt < 0.5) {
            $ux = 1.0;
            $uy = 0.0;
            $distM = 2.0;
            $dx = $barLenPt;
            $dy = 0.0;
        } else {
            $ux = $dx / $distPt;
            $uy = $dy / $distPt;
        }

        $points = [];
        if ($pitchMode === 'fixed_2m') {
            $spans = max(1, (int) round($distM / 2.0));
            $spans = min($spans, 40);
            for ($i = 0; $i <= $spans; $i++) {
                $points[] = [
                    'x' => round($startX + $ux * ($i * $barLenPt), 2),
                    'y' => round($startY + $uy * ($i * $barLenPt), 2),
                ];
            }
        } else {
            $spans = max(1, (int) ceil($distM / 2.0));
            $spans = min($spans, 40);
            for ($i = 0; $i <= $spans; $i++) {
                $t = $i / $spans;
                $points[] = [
                    'x' => round($startX + $dx * $t, 2),
                    'y' => round($startY + $dy * $t, 2),
                ];
            }
        }

        $groupKey = $existingStartCone?->group_key ?: (string) Str::uuid();

        return DB::transaction(function () use (
            $siteMap,
            $points,
            $color,
            $barStyle,
            $labelPrefix,
            $groupKey,
            $existingStartCone,
            $data,
            $userId
        ): array {
            $coneEquipmentId = $this->paletteResolver->resolveConeEquipmentId(
                isset($data['equipment_id']) ? (int) $data['equipment_id'] : null
            );
            $weightEquipmentId = $this->paletteResolver->resolveWeightEquipmentId(
                isset($data['weight_equipment_id']) ? (int) $data['weight_equipment_id'] : null
            );
            $barEquipmentId = $this->paletteResolver->resolveBarEquipmentId(
                isset($data['bar_equipment_id']) ? (int) $data['bar_equipment_id'] : null
            );

            $chainCones = [];
            $createdCones = [];

            foreach ($points as $idx => $pt) {
                if ($idx === 0 && $existingStartCone !== null) {
                    if ($existingStartCone->group_key === null) {
                        $existingStartCone->group_key = $groupKey;
                        $this->repository->saveCone($existingStartCone);
                    }
                    $chainCones[] = $existingStartCone;

                    continue;
                }

                $cone = new SiteMapCone([
                    'site_map_id' => $siteMap->id,
                    'equipment_id' => $coneEquipmentId,
                    'weight_equipment_id' => $weightEquipmentId,
                    'pos_x' => $pt['x'],
                    'pos_y' => $pt['y'],
                    'color' => $color,
                    'label' => $labelPrefix !== null ? sprintf('%s%d', $labelPrefix, $idx + 1) : null,
                    'group_key' => $groupKey,
                ]);
                $savedCone = $this->repository->saveCone($cone);
                $chainCones[] = $savedCone;
                $createdCones[] = $savedCone;
            }

            $createdBars = [];
            $chainCount = count($chainCones);
            for ($i = 0; $i < $chainCount - 1; $i++) {
                $bar = new SiteMapConeBar([
                    'site_map_id' => $siteMap->id,
                    'equipment_id' => $barEquipmentId,
                    'start_cone_id' => $chainCones[$i]->id,
                    'end_cone_id' => $chainCones[$i + 1]->id,
                    'bar_style' => $barStyle,
                    'group_key' => $groupKey,
                ]);
                $createdBars[] = $this->repository->saveBar($bar);
            }

            $this->syncAfterMutation($siteMap, $userId);

            return [
                'cones' => $createdCones,
                'bars' => $createdBars,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBarricade(SiteMap $siteMap, array $data, ?int $userId = null): SiteMapBarricade
    {
        $this->assertConeMap($siteMap);

        return DB::transaction(function () use ($siteMap, $data, $userId): SiteMapBarricade {
            $barricadeType = (string) ($data['barricade_type'] ?? BarricadeType::TypeA->value);
            $equipmentId = $this->paletteResolver->resolveBarricadeEquipmentId(
                $barricadeType,
                isset($data['equipment_id']) ? (int) $data['equipment_id'] : null
            );
            $rotation = (int) ($data['rotation'] ?? 0);
            $normalizedRot = (($rotation % 360) + 360) % 360;

            $barricade = new SiteMapBarricade([
                'site_map_id' => $siteMap->id,
                'equipment_id' => $equipmentId,
                'barricade_type' => $barricadeType,
                'pos_x' => round((float) $data['pos_x'], 2),
                'pos_y' => round((float) $data['pos_y'], 2),
                'rotation' => $normalizedRot,
                'label' => $data['label'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $saved = $this->repository->saveBarricade($barricade);
            $this->syncAfterMutation($siteMap, $userId);

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBarricade(SiteMap $siteMap, SiteMapBarricade $barricade, array $data, ?int $userId = null): SiteMapBarricade
    {
        $this->assertConeMap($siteMap);
        if ((int) $barricade->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定されたバリケードはこの図面に属していません。');
        }

        return DB::transaction(function () use ($siteMap, $barricade, $data, $userId): SiteMapBarricade {
            $saved = $this->applyBarricadeUpdate($barricade, $data);
            $this->syncAfterMutation($siteMap, $userId);

            return $saved;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, SiteMapBarricade>
     */
    public function bulkUpdateBarricades(SiteMap $siteMap, array $items, ?int $userId = null): Collection
    {
        $this->assertConeMap($siteMap);

        return DB::transaction(function () use ($siteMap, $items, $userId): Collection {
            $ids = collect($items)->pluck('id')->filter()->map(static fn (mixed $id): int => (int) $id)->unique()->values()->all();
            $existingMap = $this->repository->findBarricadesByIds($siteMap, $ids)->keyBy('id');

            foreach ($items as $itemData) {
                $id = (int) ($itemData['id'] ?? 0);
                /** @var SiteMapBarricade|null $barricade */
                $barricade = $existingMap->get($id);
                if (! $barricade) {
                    continue;
                }
                $this->applyBarricadeUpdate($barricade, $itemData);
            }

            $this->syncAfterMutation($siteMap, $userId);

            return $this->repository->getBarricades($siteMap);
        });
    }

    public function deleteBarricade(SiteMap $siteMap, SiteMapBarricade $barricade, ?int $userId = null): void
    {
        $this->assertConeMap($siteMap);
        if ((int) $barricade->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定されたバリケードはこの図面に属していません。');
        }

        DB::transaction(function () use ($siteMap, $barricade, $userId): void {
            $extraIds = [(int) $barricade->equipment_id];
            $this->repository->deleteBarricade($barricade);
            $this->syncAfterMutation($siteMap, $userId, $extraIds);
        });
    }

    public function clearAll(SiteMap $siteMap, ?int $userId = null): void
    {
        $this->assertConeMap($siteMap);

        DB::transaction(function () use ($siteMap, $userId): void {
            $extraIds = array_values(array_unique(array_filter(array_merge(
                $this->repository->getCones($siteMap)->flatMap(static fn (SiteMapCone $c): array => [$c->equipment_id, $c->weight_equipment_id])->all(),
                $this->repository->getBars($siteMap)->pluck('equipment_id')->all(),
                $this->repository->getBarricades($siteMap)->pluck('equipment_id')->all()
            ))));
            $this->calloutRepository->clearForSiteMap($siteMap);
            $this->repository->clearAll($siteMap);
            $this->syncAfterMutation($siteMap, $userId, $extraIds);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function applyConeUpdate(SiteMapCone $cone, array $data): SiteMapCone
    {
        $posChanged = false;

        if (array_key_exists('pos_x', $data) && $data['pos_x'] !== null) {
            $cone->pos_x = round((float) $data['pos_x'], 2);
            $posChanged = true;
        }
        if (array_key_exists('pos_y', $data) && $data['pos_y'] !== null) {
            $cone->pos_y = round((float) $data['pos_y'], 2);
            $posChanged = true;
        }
        if (isset($data['color'])) {
            $cone->color = (string) $data['color'];
        }
        if (isset($data['equipment_id']) && $data['equipment_id'] !== '') {
            $cone->equipment_id = $this->paletteResolver->resolveConeEquipmentId((int) $data['equipment_id']);
        }
        if (array_key_exists('weight_equipment_id', $data)) {
            $cone->weight_equipment_id = $data['weight_equipment_id'] !== null && $data['weight_equipment_id'] !== ''
                ? $this->paletteResolver->resolveWeightEquipmentId((int) $data['weight_equipment_id'])
                : null;
        }
        if (array_key_exists('label', $data)) {
            $cone->label = $data['label'] !== '' ? $data['label'] : null;
        }
        if (array_key_exists('notes', $data)) {
            $cone->notes = $data['notes'];
        }

        $saved = $this->repository->saveCone($cone);

        if ($posChanged) {
            $this->calloutRepository->syncAnchorByTargetCone($saved);
        }

        return $saved;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function applyBarricadeUpdate(SiteMapBarricade $barricade, array $data): SiteMapBarricade
    {
        $posChanged = false;

        if (isset($data['barricade_type'])) {
            $barricade->barricade_type = (string) $data['barricade_type'];
            if (! isset($data['equipment_id'])) {
                $barricade->equipment_id = $this->paletteResolver->resolveBarricadeEquipmentId($barricade->barricade_type->value);
            }
        }
        if (isset($data['equipment_id']) && $data['equipment_id'] !== '') {
            $barricade->equipment_id = $this->paletteResolver->resolveBarricadeEquipmentId(
                $barricade->barricade_type->value,
                (int) $data['equipment_id']
            );
        }
        if (array_key_exists('pos_x', $data) && $data['pos_x'] !== null) {
            $barricade->pos_x = round((float) $data['pos_x'], 2);
            $posChanged = true;
        }
        if (array_key_exists('pos_y', $data) && $data['pos_y'] !== null) {
            $barricade->pos_y = round((float) $data['pos_y'], 2);
            $posChanged = true;
        }
        if (array_key_exists('rotation', $data) && $data['rotation'] !== null) {
            $rot = (int) $data['rotation'];
            $barricade->rotation = (($rot % 360) + 360) % 360;
        }
        if (array_key_exists('label', $data)) {
            $barricade->label = $data['label'] !== '' ? $data['label'] : null;
        }
        if (array_key_exists('notes', $data)) {
            $barricade->notes = $data['notes'];
        }

        $saved = $this->repository->saveBarricade($barricade);

        if ($posChanged) {
            $this->calloutRepository->syncAnchorByTargetBarricade($saved);
        }

        return $saved;
    }

    /**
     * @param  Collection<int, SiteMapConeBar>  $bars
     */
    protected function areConesConnected(Collection $bars, int $startId, int $targetId): bool
    {
        return (new ConeGraphValidator)->areConnected($bars, $startId, $targetId);
    }

    /**
     * @param  list<int>  $extraEquipmentIds
     */
    protected function syncAfterMutation(SiteMap $siteMap, ?int $userId, array $extraEquipmentIds = []): void
    {
        $this->touchUpdatedBy($siteMap, $userId);
        $siteMap->loadMissing('festivalEdition');
        if ($siteMap->festivalEdition !== null) {
            $this->equipmentSyncService->syncRequiredQuantitiesForEdition($siteMap->festivalEdition, $userId, $extraEquipmentIds);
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

    protected function assertConeMap(SiteMap $siteMap): void
    {
        if ($siteMap->mapTypeEnum() !== SiteMapType::Cone) {
            throw new DomainException('この図面はカラーコーン配置図ではありません。');
        }
    }
}
