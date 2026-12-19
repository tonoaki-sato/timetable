<?php

namespace App\Repositories\Contracts;

use App\DTOs\BoothFacilityFilterDTO;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface BoothFacilityMasterRepositoryInterface
{
    /**
     * 開催年次単位のブース・設備マスター集計値（区分別・参加日程別・エリア×形態別）を DB 側で集計して取得
     *
     * @return array{
     *   total_booths: int,
     *   total_facilities: int,
     *   total_masters: int,
     *   categories: array<string, int>,
     *   participation_days: array<string, int>,
     *   area_totals: array<int, int>,
     *   area_booth_types: array<int, array<string, int>>
     * }
     */
    public function getSummaryAggregates(int $festivalEditionId): array;

    /**
     * 指定開催年次配下のブース・設備マスター一覧を取得（統合白地図エディタ・同期等用、任意で日番号フィルタ可）
     *
     * @return Collection<int, BoothFacilityMaster>
     */
    public function getForFestivalEdition(int $festivalEditionId, ?int $dayNumber = null): Collection;

    /**
     * ブース・設備マスター一覧をページネーション取得（絞り込み・検索・ソート対応）
     */
    public function paginate(
        FestivalEdition $edition,
        BoothFacilityFilterDTO $filter,
    ): LengthAwarePaginator;

    /**
     * IDでブース・設備マスターを取得（関連データ付き）
     */
    public function findWithRelations(int $id): ?BoothFacilityMaster;

    /**
     * ブース・設備マスターを新規登録
     *
     * @param  array<string, mixed>  $data
     */
    public function create(FestivalEdition $edition, array $data): BoothFacilityMaster;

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
    public function searchQuick(string $keyword, ?int $festivalEditionId = null, int $limit = 5): Collection;

    /**
     * 開催年次・出店者IDごとのござ市ブース登録名称（booth_facility_masters.name のみ）を一括取得
     *
     * @param  list<int>  $vendorIds
     * @return array<int, list<string>>
     */
    public function getGozaBoothNamesByVendor(int $festivalEditionId, array $vendorIds): array;
}
