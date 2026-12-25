<?php

namespace App\Services\SiteMap;

use App\Enums\SiteMapCalloutColor;
use App\Enums\SiteMapType;
use App\Models\SiteMap;
use App\Models\SiteMapCallout;
use App\Repositories\Contracts\SiteMapCalloutRepositoryInterface;
use App\Repositories\Contracts\SiteMapConeRepositoryInterface;
use App\Repositories\Contracts\SiteMapLogisticsRepositoryInterface;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class SiteMapCalloutService
{
    private const array TARGET_KEYS = [
        'target_placement_id',
        'target_cone_id',
        'target_barricade_id',
        'target_route_id',
        'target_point_id',
    ];

    public function __construct(
        protected SiteMapCalloutRepositoryInterface $calloutRepository,
        protected SiteMapPlacementRepositoryInterface $placementRepository,
        protected SiteMapConeRepositoryInterface $coneRepository,
        protected SiteMapLogisticsRepositoryInterface $logisticsRepository,
    ) {}

    /**
     * 吹き出し・独立メモを新規作成
     *
     * @param  array<string, mixed>  $data
     */
    public function create(SiteMap $siteMap, array $data, ?int $userId = null): SiteMapCallout
    {
        return DB::transaction(function () use ($siteMap, $data, $userId): SiteMapCallout {
            $showLeader = array_key_exists('show_leader', $data) ? (bool) $data['show_leader'] : true;
            $targets = $showLeader
                ? $this->resolveTargetsForMap($siteMap, $data)
                : $this->emptyTargets();

            $boxX = round((float) $data['box_x'], 2);
            $boxY = round((float) $data['box_y'], 2);
            $defaultWidth = $siteMap->mapTypeEnum() === SiteMapType::LogisticsRoute ? 80.0 : 76.0;
            $boxWidth = round((float) ($data['box_width'] ?? $defaultWidth), 2);
            $boxHeight = round((float) ($data['box_height'] ?? 28.0), 2);

            [$anchorX, $anchorY] = $this->resolveInitialAnchor(
                $siteMap,
                $targets,
                $showLeader,
                $data,
                $boxX,
                $boxY,
                $boxHeight
            );

            $defaultColor = $siteMap->mapTypeEnum() === SiteMapType::LogisticsRoute
                ? SiteMapCalloutColor::Blue->value
                : SiteMapCalloutColor::Amber->value;

            $callout = new SiteMapCallout([
                'site_map_id' => $siteMap->id,
                'target_placement_id' => $targets['target_placement_id'],
                'target_cone_id' => $targets['target_cone_id'],
                'target_barricade_id' => $targets['target_barricade_id'],
                'target_route_id' => $targets['target_route_id'],
                'target_point_id' => $targets['target_point_id'],
                'show_leader' => $showLeader,
                'anchor_x' => round($anchorX, 2),
                'anchor_y' => round($anchorY, 2),
                'box_x' => $boxX,
                'box_y' => $boxY,
                'box_width' => $boxWidth,
                'box_height' => $boxHeight,
                'title' => $this->nullableTrim($data['title'] ?? null),
                'body' => (string) $data['body'],
                'color_theme' => (string) ($data['color_theme'] ?? $defaultColor),
                'font_size' => isset($data['font_size']) && $data['font_size'] !== '' ? (float) $data['font_size'] : null,
            ]);

            $saved = $this->calloutRepository->save($callout);
            $this->touchUpdatedBy($siteMap, $userId);

            return $saved;
        });
    }

    /**
     * 吹き出し・独立メモを更新
     *
     * @param  array<string, mixed>  $data
     */
    public function update(SiteMap $siteMap, SiteMapCallout $callout, array $data, ?int $userId = null): SiteMapCallout
    {
        $this->assertOwnership($siteMap, $callout);

        return DB::transaction(function () use ($siteMap, $callout, $data, $userId): SiteMapCallout {
            $wasShowingLeader = (bool) $callout->show_leader;
            $nextShowLeader = array_key_exists('show_leader', $data) && $data['show_leader'] !== null
                ? (bool) $data['show_leader']
                : $wasShowingLeader;

            $callout->show_leader = $nextShowLeader;

            if (! $nextShowLeader) {
                $this->clearTargetColumns($callout);
            } elseif ($this->hasAnyTargetKey($data)) {
                $targets = $this->resolveTargetsForUpdate($siteMap, $callout, $data);
                foreach (self::TARGET_KEYS as $key) {
                    $callout->{$key} = $targets[$key];
                }
            }

            foreach (['anchor_x', 'anchor_y', 'box_x', 'box_y', 'box_width', 'box_height'] as $coordKey) {
                if (array_key_exists($coordKey, $data) && $data[$coordKey] !== null) {
                    $callout->{$coordKey} = round((float) $data[$coordKey], 2);
                }
            }

            // 独立メモ → 吹き出し切替時に、アンカーがボックス内にある場合は自動で外側へ配置
            if (! $wasShowingLeader && $nextShowLeader && ! $this->hasExplicitAnchor($data)) {
                $ax = (float) $callout->anchor_x;
                $ay = (float) $callout->anchor_y;
                $bx = (float) $callout->box_x;
                $by = (float) $callout->box_y;
                $bw = (float) $callout->box_width;
                $bh = (float) $callout->box_height;

                if ($ax >= $bx && $ax <= $bx + $bw && $ay >= $by && $ay <= $by + $bh) {
                    $callout->anchor_x = $bx >= 30.0
                        ? round($bx - 20.0, 2)
                        : round($bx + $bw + 20.0, 2);
                    $callout->anchor_y = round($by + ($bh / 2.0), 2);
                }
            }

            if (array_key_exists('title', $data)) {
                $callout->title = $this->nullableTrim($data['title']);
            }
            if (array_key_exists('body', $data) && $data['body'] !== null) {
                $callout->body = (string) $data['body'];
            }
            if (isset($data['color_theme'])) {
                $callout->color_theme = (string) $data['color_theme'];
            }
            if (array_key_exists('font_size', $data)) {
                $callout->font_size = $data['font_size'] !== null && $data['font_size'] !== ''
                    ? (float) $data['font_size']
                    : null;
            }

            $saved = $this->calloutRepository->save($callout);
            $this->touchUpdatedBy($siteMap, $userId);

            return $saved;
        });
    }

    /**
     * 吹き出し・独立メモを削除
     */
    public function delete(SiteMap $siteMap, SiteMapCallout $callout, ?int $userId = null): void
    {
        $this->assertOwnership($siteMap, $callout);

        DB::transaction(function () use ($siteMap, $callout, $userId): void {
            $this->calloutRepository->delete($callout);
            $this->touchUpdatedBy($siteMap, $userId);
        });
    }

    protected function assertOwnership(SiteMap $siteMap, SiteMapCallout $callout): void
    {
        if ((int) $callout->site_map_id !== (int) $siteMap->id) {
            throw new DomainException('指定された吹き出しはこの図面に属していません。');
        }
    }

    /**
     * @return array<string, int|null>
     */
    protected function emptyTargets(): array
    {
        return array_fill_keys(self::TARGET_KEYS, null);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, int|null>
     */
    protected function resolveTargetsForMap(SiteMap $siteMap, array $data): array
    {
        $targets = $this->emptyTargets();
        $activeKeys = array_values(array_filter(
            self::TARGET_KEYS,
            static fn (string $k): bool => ! empty($data[$k])
        ));

        if (count($activeKeys) > 1) {
            throw new DomainException('吹き出しの紐づけ先は1つだけ指定してください。');
        }

        if ($activeKeys === []) {
            return $targets;
        }

        $key = $activeKeys[0];
        $id = (int) $data[$key];
        $this->verifyTargetExistsOnMap($siteMap, $key, $id);
        $targets[$key] = $id;

        return $targets;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, int|null>
     */
    protected function resolveTargetsForUpdate(SiteMap $siteMap, SiteMapCallout $callout, array $data): array
    {
        $targets = [];
        foreach (self::TARGET_KEYS as $key) {
            $targets[$key] = $callout->{$key} !== null ? (int) $callout->{$key} : null;
        }

        $assignedKey = null;
        foreach (self::TARGET_KEYS as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            if (! empty($data[$key])) {
                $id = (int) $data[$key];
                $this->verifyTargetExistsOnMap($siteMap, $key, $id);
                $assignedKey = $key;
                $targets = $this->emptyTargets();
                $targets[$key] = $id;
            } else {
                $targets[$key] = null;
            }
        }

        if ($assignedKey !== null) {
            foreach (self::TARGET_KEYS as $key) {
                if ($key !== $assignedKey) {
                    $targets[$key] = null;
                }
            }
        }

        return $targets;
    }

    protected function verifyTargetExistsOnMap(SiteMap $siteMap, string $targetKey, int $targetId): void
    {
        $mapType = $siteMap->mapTypeEnum();

        match (true) {
            $targetKey === 'target_placement_id' && $mapType === SiteMapType::BoothFacility => $this->requirePlacement($siteMap, $targetId),
            $targetKey === 'target_cone_id' && $mapType === SiteMapType::Cone => $this->requireCone($siteMap, $targetId),
            $targetKey === 'target_barricade_id' && $mapType === SiteMapType::Cone => $this->requireBarricade($siteMap, $targetId),
            $targetKey === 'target_route_id' && $mapType === SiteMapType::LogisticsRoute => $this->requireRoute($siteMap, $targetId),
            $targetKey === 'target_point_id' && $mapType === SiteMapType::LogisticsRoute => $this->requirePoint($siteMap, $targetId),
            default => throw new DomainException('この図面種別では指定した紐づけ先を利用できません。'),
        };
    }

    /**
     * @param  array<string, int|null>  $targets
     * @param  array<string, mixed>  $data
     * @return array{float, float}
     */
    protected function resolveInitialAnchor(
        SiteMap $siteMap,
        array $targets,
        bool $showLeader,
        array $data,
        float $boxX,
        float $boxY,
        float $boxHeight,
    ): array {
        $hasX = isset($data['anchor_x']) && $data['anchor_x'] !== '';
        $hasY = isset($data['anchor_y']) && $data['anchor_y'] !== '';

        if (! $showLeader) {
            return [
                $hasX ? (float) $data['anchor_x'] : $boxX,
                $hasY ? (float) $data['anchor_y'] : $boxY,
            ];
        }

        $anchorX = $hasX ? (float) $data['anchor_x'] : null;
        $anchorY = $hasY ? (float) $data['anchor_y'] : null;

        if ($targets['target_placement_id'] !== null && ($anchorX === null || $anchorY === null)) {
            $p = $this->placementRepository->findForSiteMap($siteMap, $targets['target_placement_id']);
            if ($p !== null) {
                $anchorX ??= (float) $p->pos_x + ((float) $p->width / 2.0);
                $anchorY ??= (float) $p->pos_y + ((float) $p->height / 2.0);
            }
        } elseif ($targets['target_cone_id'] !== null && ($anchorX === null || $anchorY === null)) {
            $cone = $this->coneRepository->findConeById($siteMap, $targets['target_cone_id']);
            if ($cone !== null) {
                $anchorX ??= (float) $cone->pos_x;
                $anchorY ??= (float) $cone->pos_y;
            }
        } elseif ($targets['target_barricade_id'] !== null && ($anchorX === null || $anchorY === null)) {
            $barricade = $this->coneRepository->findBarricadeById($siteMap, $targets['target_barricade_id']);
            if ($barricade !== null) {
                $anchorX ??= (float) $barricade->pos_x;
                $anchorY ??= (float) $barricade->pos_y;
            }
        } elseif ($targets['target_route_id'] !== null && ($anchorX === null || $anchorY === null)) {
            $route = $this->logisticsRepository->findRoute($siteMap, $targets['target_route_id']);
            $firstWp = $route !== null && is_array($route->waypoints) ? ($route->waypoints[0] ?? null) : null;
            if (is_array($firstWp) && isset($firstWp['x'], $firstWp['y'])) {
                $anchorX ??= (float) $firstWp['x'];
                $anchorY ??= (float) $firstWp['y'];
            }
        } elseif ($targets['target_point_id'] !== null && ($anchorX === null || $anchorY === null)) {
            $point = $this->logisticsRepository->findPoint($siteMap, $targets['target_point_id']);
            if ($point !== null) {
                $anchorX ??= (float) $point->pos_x;
                $anchorY ??= (float) $point->pos_y;
            }
        }

        return [
            $anchorX ?? ($boxX >= 30.0 ? $boxX - 20.0 : $boxX + 96.0),
            $anchorY ?? ($boxY + ($boxHeight / 2.0)),
        ];
    }

    protected function requirePlacement(SiteMap $siteMap, int $placementId): void
    {
        if ($this->placementRepository->findForSiteMap($siteMap, $placementId) === null) {
            throw new DomainException('紐づけ対象のブース・設備配置が存在しません。');
        }
    }

    protected function requireCone(SiteMap $siteMap, int $coneId): void
    {
        if ($this->coneRepository->findConeById($siteMap, $coneId) === null) {
            throw new DomainException('紐づけ対象のカラーコーンが存在しません。');
        }
    }

    protected function requireBarricade(SiteMap $siteMap, int $barricadeId): void
    {
        if ($this->coneRepository->findBarricadeById($siteMap, $barricadeId) === null) {
            throw new DomainException('紐づけ対象のバリケードが存在しません。');
        }
    }

    protected function requireRoute(SiteMap $siteMap, int $routeId): void
    {
        if ($this->logisticsRepository->findRoute($siteMap, $routeId) === null) {
            throw new DomainException('紐づけ対象の移動経路が存在しません。');
        }
    }

    protected function requirePoint(SiteMap $siteMap, int $pointId): void
    {
        if ($this->logisticsRepository->findPoint($siteMap, $pointId) === null) {
            throw new DomainException('紐づけ対象の拠点ポイントが存在しません。');
        }
    }

    protected function clearTargetColumns(SiteMapCallout $callout): void
    {
        foreach (self::TARGET_KEYS as $key) {
            $callout->{$key} = null;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function hasAnyTargetKey(array $data): bool
    {
        foreach (self::TARGET_KEYS as $key) {
            if (array_key_exists($key, $data)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function hasExplicitAnchor(array $data): bool
    {
        return (array_key_exists('anchor_x', $data) && $data['anchor_x'] !== null)
            || (array_key_exists('anchor_y', $data) && $data['anchor_y'] !== null);
    }

    protected function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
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
