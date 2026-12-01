<?php

namespace App\Services;

use App\Enums\VisitorMap\VisitorBaseMapSource;
use App\Enums\VisitorMap\VisitorMapLayoutTemplate;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Enums\VisitorMap\VisitorMapStatus;
use App\Enums\VisitorMap\VisitorMapThemeStyle;
use App\Models\Timetable;
use App\Models\User;
use App\Models\VisitorMap;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use App\Services\VisitorMap\VisitorMapAssetStorage;
use App\Services\VisitorMap\VisitorMapSyncService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class VisitorMapService
{
    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected TimetableRepositoryInterface $timetableRepository,
        protected VisitorMapSyncService $syncService,
        protected VisitorMapAssetStorage $assetStorage,
    ) {}

    /**
     * 一覧画面用データを取得
     *
     * @return array<string, mixed>
     */
    public function getIndexViewData(?int $festivalEditionId = null, ?string $status = null): array
    {
        $editions = $this->editionRepository->getAllWithCounts();
        $maps = $this->repository->getFilteredWithCounts($festivalEditionId, $status);

        $timetables = Timetable::query()
            ->with('festivalEdition')
            ->orderByDesc('target_date')
            ->orderBy('id')
            ->get();

        return [
            'visitorMaps' => $maps,
            'editions' => $editions,
            'timetables' => $timetables,
            'selectedEditionId' => $festivalEditionId,
            'selectedStatus' => $status,
            'statuses' => VisitorMapStatus::cases(),
            'layouts' => VisitorMapLayoutTemplate::cases(),
            'paperSizes' => VisitorMapPaperSize::cases(),
            'themeStyles' => VisitorMapThemeStyle::cases(),
            'totalMapsCount' => $maps->count(),
            'publishedMapsCount' => $maps->where('status', VisitorMapStatus::Published)->count(),
            'totalSpotsCount' => (int) $maps->sum('spots_count'),
        ];
    }

    /**
     * 来場者マップを新規作成（参照元日程指定時は白地図位置・会場配置を取り込み）
     *
     * @param  array<string, mixed>  $data
     */
    public function createMap(array $data, ?User $creator = null): VisitorMap
    {
        return DB::transaction(function () use ($data, $creator): VisitorMap {
            $sourceTimetableId = ! empty($data['source_timetable_id']) ? (int) $data['source_timetable_id'] : null;

            $map = $this->repository->createMap([
                'festival_edition_id' => (int) $data['festival_edition_id'],
                'source_timetable_id' => $sourceTimetableId,
                'title' => (string) $data['title'],
                'subtitle' => $data['subtitle'] ?? '2026年10月11日(日)・12日(月・祝) 11:00〜17:00（通行止め 10:00〜18:00）',
                'status' => $data['status'] ?? VisitorMapStatus::Draft->value,
                'layout_template' => $data['layout_template'] ?? VisitorMapLayoutTemplate::TwoSideSplit->value,
                'paper_size' => $data['paper_size'] ?? VisitorMapPaperSize::A3->value,
                'theme_style' => $data['theme_style'] ?? VisitorMapThemeStyle::ShukubaEdo->value,
                'theme_bg_color' => $data['theme_bg_color'] ?? '#F9F2E2',
                'base_map_source' => $data['base_map_source'] ?? VisitorBaseMapSource::Builtin->value,
                'builtin_map_key' => 'hodogaya_shukuba_v1',
                'canvas_viewbox' => '0 0 960 330',
                'show_legend' => array_key_exists('show_legend', $data) ? (bool) $data['show_legend'] : true,
                'footer_note' => $data['footer_note'] ?? null,
                'credit_text' => $data['credit_text'] ?? '主催：保土ケ谷宿場まつり実行委員会・保土ケ谷駅西口商店街',
                'created_by' => $creator?->id,
            ]);

            if ($sourceTimetableId !== null) {
                $timetable = Timetable::find($sourceTimetableId);
                if ($timetable instanceof Timetable) {
                    $this->syncService->initialPopulateFromTimetable($map, $timetable);
                } else {
                    $this->syncService->ensureDefaultCategories($map);
                }
            } else {
                $this->syncService->ensureDefaultCategories($map);
            }

            return $map->refresh();
        });
    }

    /**
     * マップ基本設定を更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateMapSettings(VisitorMap $visitorMap, array $data): VisitorMap
    {
        $payload = [
            'title' => $data['title'] ?? $visitorMap->title,
            'subtitle' => array_key_exists('subtitle', $data) ? $data['subtitle'] : $visitorMap->subtitle,
            'status' => $data['status'] ?? ($visitorMap->status?->value ?? VisitorMapStatus::Draft->value),
            'layout_template' => $data['layout_template'] ?? ($visitorMap->layout_template?->value ?? VisitorMapLayoutTemplate::TwoSideSplit->value),
            'paper_size' => $data['paper_size'] ?? ($visitorMap->paper_size?->value ?? VisitorMapPaperSize::A3->value),
            'theme_style' => $data['theme_style'] ?? ($visitorMap->theme_style?->value ?? VisitorMapThemeStyle::ShukubaEdo->value),
            'theme_bg_color' => $data['theme_bg_color'] ?? ($visitorMap->theme_bg_color ?: '#F9F2E2'),
            'show_legend' => array_key_exists('show_legend', $data) ? (bool) $data['show_legend'] : (bool) $visitorMap->show_legend,
            'footer_note' => array_key_exists('footer_note', $data) ? $data['footer_note'] : $visitorMap->footer_note,
            'credit_text' => array_key_exists('credit_text', $data) ? $data['credit_text'] : $visitorMap->credit_text,
        ];

        if (array_key_exists('source_timetable_id', $data)) {
            $payload['source_timetable_id'] = ! empty($data['source_timetable_id']) ? (int) $data['source_timetable_id'] : null;
        }

        return $this->repository->updateMap($visitorMap, $payload);
    }

    /**
     * ベースマップ種別（内蔵SVG / 独自アップロード）および北側・南側キャラクター画像を更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateBaseMapAndMascots(
        VisitorMap $visitorMap,
        array $data,
        ?UploadedFile $northBaseMapFile = null,
        ?UploadedFile $southBaseMapFile = null,
        ?UploadedFile $northEmblemFile = null,
        ?UploadedFile $southEmblemFile = null,
    ): VisitorMap {
        $createdPaths = [];
        $oldPathsToDelete = [];

        try {
            $payload = [
                'base_map_source' => $data['base_map_source'] ?? ($visitorMap->base_map_source?->value ?? VisitorBaseMapSource::Builtin->value),
            ];

            if ($northBaseMapFile !== null) {
                $res = $this->assetStorage->storeBaseMapAsset($northBaseMapFile, 'north_map');
                $createdPaths[] = $res['path'];
                if ($visitorMap->custom_base_map_path) {
                    $oldPathsToDelete[] = $visitorMap->custom_base_map_path;
                }
                $payload['custom_base_map_path'] = $res['path'];
                $payload['custom_base_map_mime'] = $res['mime'];
                if ($res['viewbox']) {
                    $payload['canvas_viewbox'] = $res['viewbox'];
                }
            }

            if ($southBaseMapFile !== null) {
                $res = $this->assetStorage->storeBaseMapAsset($southBaseMapFile, 'south_map');
                $createdPaths[] = $res['path'];
                if ($visitorMap->custom_south_base_map_path) {
                    $oldPathsToDelete[] = $visitorMap->custom_south_base_map_path;
                }
                $payload['custom_south_base_map_path'] = $res['path'];
                $payload['custom_south_base_map_mime'] = $res['mime'];
            }

            if (! empty($data['reset_north_emblem'])) {
                if ($visitorMap->north_emblem_path) {
                    $oldPathsToDelete[] = $visitorMap->north_emblem_path;
                }
                $payload['north_emblem_path'] = null;
            } elseif ($northEmblemFile !== null) {
                $res = $this->assetStorage->storeBaseMapAsset($northEmblemFile, 'north_mascot');
                $createdPaths[] = $res['path'];
                if ($visitorMap->north_emblem_path) {
                    $oldPathsToDelete[] = $visitorMap->north_emblem_path;
                }
                $payload['north_emblem_path'] = $res['path'];
            }

            if (! empty($data['reset_south_emblem'])) {
                if ($visitorMap->south_emblem_path) {
                    $oldPathsToDelete[] = $visitorMap->south_emblem_path;
                }
                $payload['south_emblem_path'] = null;
            } elseif ($southEmblemFile !== null) {
                $res = $this->assetStorage->storeBaseMapAsset($southEmblemFile, 'south_mascot');
                $createdPaths[] = $res['path'];
                if ($visitorMap->south_emblem_path) {
                    $oldPathsToDelete[] = $visitorMap->south_emblem_path;
                }
                $payload['south_emblem_path'] = $res['path'];
            }

            if ($payload['base_map_source'] === VisitorBaseMapSource::Builtin->value) {
                $payload['builtin_map_key'] = 'hodogaya_shukuba_v1';
                $payload['canvas_viewbox'] = '0 0 960 330';
            }

            $updated = $this->repository->updateMap($visitorMap, $payload);

            foreach ($oldPathsToDelete as $oldPath) {
                $this->assetStorage->deleteCustomAssetIfUnused($oldPath, $updated->id);
            }

            return $updated;
        } catch (Throwable $e) {
            foreach ($createdPaths as $newPath) {
                $this->assetStorage->deleteCustomAssetIfUnused($newPath);
            }
            throw $e;
        }
    }

    /**
     * マップ削除と未使用アップロード画像クリーンアップ
     */
    public function deleteMap(VisitorMap $visitorMap): void
    {
        $paths = array_filter([
            $visitorMap->custom_base_map_path,
            $visitorMap->custom_south_base_map_path,
            $visitorMap->north_emblem_path,
            $visitorMap->south_emblem_path,
        ]);

        $mapId = $visitorMap->id;
        $this->repository->deleteMap($visitorMap);

        foreach ($paths as $path) {
            $this->assetStorage->deleteCustomAssetIfUnused($path, $mapId);
        }
    }
}
