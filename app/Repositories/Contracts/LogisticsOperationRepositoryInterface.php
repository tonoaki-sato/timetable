<?php

namespace App\Repositories\Contracts;

use App\Models\FestivalEdition;
use App\Models\LogisticsOperation;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Collection;

interface LogisticsOperationRepositoryInterface
{
    /**
     * 指定開催回次に属する搬入出作業一覧（関連明細・拠点・班・立会含む）を取得
     *
     * @return Collection<int, LogisticsOperation>
     */
    public function getForEdition(FestivalEdition $edition): Collection;

    /**
     * 指定開催回次かつ指定実施日に該当する搬入出作業一覧を取得
     *
     * @return Collection<int, LogisticsOperation>
     */
    public function getForEditionAndDate(int $editionId, string $targetDate): Collection;

    /**
     * source_key で搬入出作業を検索
     */
    public function findBySourceKey(FestivalEdition $edition, string $sourceKey): ?LogisticsOperation;

    /**
     * 新規搬入出作業を作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): LogisticsOperation;

    /**
     * 搬入出作業を更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(LogisticsOperation $operation, array $attributes): bool;

    /**
     * 搬入出作業を削除
     */
    public function delete(LogisticsOperation $operation): bool;

    /**
     * 指定開催回次の搬入出作業を一括削除
     */
    public function clearForEdition(FestivalEdition $edition): int;

    /**
     * 指定拠点ID群（出発または到着）に関連する搬入出作業を取得
     *
     * @param  array<int, int>  $locationIds
     * @return Collection<int, LogisticsOperation>
     */
    public function getOperationsForLocations(array $locationIds, string $direction, ?Timetable $timetable = null): Collection;

    /**
     * 指定開催回次のステータス別件数を集計
     *
     * @return array{planned: int, in_progress: int, completed: int, cancelled: int}
     */
    public function countStatusesForEdition(FestivalEdition $edition): array;
}
