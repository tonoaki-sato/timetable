<?php

namespace App\Services;

use App\DTOs\SiteMap\SiteMapEditorContextDTO;
use App\DTOs\SiteMap\SiteMapFilterDTO;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\SiteBaseMapRepositoryInterface;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use App\Services\SiteMap\SiteMapTypeRegistry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SiteMapService
{
    public function __construct(
        protected SiteMapRepositoryInterface $siteMapRepository,
        protected SiteBaseMapRepositoryInterface $siteBaseMapRepository,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected SiteMapTypeRegistry $typeRegistry,
    ) {}

    /**
     * 一覧画面用データを取得
     *
     * @return array{
     *     siteMaps: Collection<int, SiteMap>,
     *     editions: Collection<int, FestivalEdition>,
     *     baseMaps: Collection<int, SiteBaseMap>
     * }
     */
    public function getIndexData(SiteMapFilterDTO $filter): array
    {
        return [
            'siteMaps' => $this->siteMapRepository->listFiltered($filter),
            'editions' => $this->editionRepository->getAllWithCounts(),
            'baseMaps' => $this->siteBaseMapRepository->getActiveOrdered(),
        ];
    }

    /**
     * 統合白地図図面を新規登録する（タイトルのみ後から更新可能）
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $userId = null): SiteMap
    {
        return DB::transaction(function () use ($data, $userId): SiteMap {
            return $this->siteMapRepository->create([
                'festival_edition_id' => (int) $data['festival_edition_id'],
                'site_base_map_id' => (int) $data['site_base_map_id'],
                'title' => trim((string) $data['title']),
                'map_type' => (string) $data['map_type'],
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);
        });
    }

    /**
     * 統合白地図図面のタイトルのみを更新する
     */
    public function updateTitle(SiteMap $siteMap, string $title, ?int $userId = null): SiteMap
    {
        return DB::transaction(function () use ($siteMap, $title, $userId): SiteMap {
            return $this->siteMapRepository->update($siteMap, [
                'title' => trim($title),
                'updated_by' => $userId,
            ]);
        });
    }

    /**
     * 統合白地図図面を削除し、種別後処理（年次機材必要数の再集計など）を実行する
     */
    public function delete(SiteMap $siteMap, ?int $userId = null): void
    {
        DB::transaction(function () use ($siteMap, $userId): void {
            $siteMap->loadMissing(['festivalEdition', 'siteMapCones', 'siteMapConeBars', 'siteMapBarricades']);
            $handler = $this->typeRegistry->resolve($siteMap->mapTypeEnum());

            $this->siteMapRepository->delete($siteMap);
            $handler->onAfterDelete($siteMap, $userId);
        });
    }

    /**
     * 統合白地図エディタ画面用の初期化コンテキストを構築
     */
    public function getEditorContext(SiteMap $siteMap): SiteMapEditorContextDTO
    {
        $siteMap->loadMissing(['festivalEdition', 'siteBaseMap']);
        $mapType = $siteMap->mapTypeEnum();
        $handler = $this->typeRegistry->resolve($mapType);

        return new SiteMapEditorContextDTO(
            siteMap: $siteMap,
            siteBaseMap: $siteMap->siteBaseMap,
            mapType: $mapType,
            payload: $handler->buildEditorPayload($siteMap),
        );
    }

    /**
     * 大きいサイズの図面表示モーダル用プレビューJSONデータを構築
     *
     * @return array<string, mixed>
     */
    public function getPreviewPayload(SiteMap $siteMap): array
    {
        $siteMap->loadMissing(['festivalEdition', 'siteBaseMap']);
        $mapType = $siteMap->mapTypeEnum();
        $handler = $this->typeRegistry->resolve($mapType);
        $baseMap = $siteMap->siteBaseMap;

        return [
            'site_map' => [
                'id' => (int) $siteMap->id,
                'title' => (string) $siteMap->title,
                'map_type' => $mapType->value,
                'map_type_label' => $mapType->label(),
                'map_type_icon' => $mapType->icon(),
                'map_type_badge_classes' => $mapType->badgeClasses(),
                'festival_edition_id' => (int) $siteMap->festival_edition_id,
                'festival_edition_label' => $siteMap->presenter()->editionLabel(),
                'editor_url' => route('site-maps.editor', $siteMap),
                'pdf_url' => route('site-maps.pdf', $siteMap),
            ],
            'base_map' => [
                'id' => (int) $baseMap->id,
                'name' => (string) $baseMap->name,
                'svg_url' => asset((string) $baseMap->svg_path),
                'viewbox' => (string) $baseMap->viewbox,
                'scale_ratio' => (float) $baseMap->scale_ratio,
            ],
            'data' => $handler->buildPreviewPayload($siteMap),
        ];
    }
}
