<?php

namespace App\Repositories\Contracts;

use App\DTOs\BoothFacilityFilterDTO;
use App\Models\BoothFacilityMaster;
use App\Models\Timetable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface BoothFacilityMasterRepositoryInterface
{
    /**
     * 運行日単位のブース・設備マスター集計値（区分別・エリア×形態別・図面配置件数）を DB 側で集計して取得
     *
     * @return array{
     *   total_booths: int,
     *   total_facilities: int,
     *   total_masters: int,
     *   placed_count: int,
     *   unplaced_count: int,
     *   categories: array<string, int>,
     *   area_totals: array<int, int>,
     *   area_booth_types: array<int, array<string, int>>
     * }
     */
    public function getSummaryAggregates(int $timetableId, ?int $siteMapId = null): array;

    /**
     * 指定開催年次配下の全運行日のブース・設備マスター一覧を取得（統合白地図エディタ用）
     *
     * @return Collection<int, BoothFacilityMaster>
     */
    public function getForFestivalEdition(int $festivalEditionId): Collection;

    /**
     * ブース・設備マスター一覧をページネーション取得（絞り込み・検索・ソート対応）
     */
    public function paginate(
        Timetable $timetable,
        BoothFacilityFilterDTO $filter,
        ?int $siteMapId = null,
    ): LengthAwarePaginator;

    /**
     * 指定運行日に属するブース・設備マスター全件を関連データ付きで取得
     *
     * @return Collection<int, BoothFacilityMaster>
     */
    public function getForTimetable(Timetable $timetable): Collection;

    /**
     * IDでブース・設備マスターを取得（関連データ付き）
     */
    public function findWithRelations(int $id): ?BoothFacilityMaster;

    /**
     * ブース・設備マスターを新規登録
     *
     * @param  array<string, mixed>  $data
     */
    public function create(Timetable $timetable, array $data): BoothFacilityMaster;

    /**
     * ブース・設備マスターを更新
     *
     * @param  array<string, mixed>  $data
     */
    public function update(BoothFacilityMaster $master, array $data): BoothFacilityMaster;

    /**
     * ブース・設備マスターを削除
     */
    public function delete(BoothFacilityMaster $master): void;

    /**
     * グローバル検索用のクイック検索
     *
     * @return Collection<int, BoothFacilityMaster>
     */
    public function searchQuick(string $keyword, ?int $timetableId = null, int $limit = 5): Collection;
}
