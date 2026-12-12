<?php

namespace App\Repositories\Contracts;

use App\DTOs\GozaApplicationFilterDTO;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface GozaApplicationRepositoryInterface
{
    public function paginate(GozaApplicationFilterDTO $filter): LengthAwarePaginator;

    /**
     * グローバル検索用のクイック検索
     *
     * @return Collection<int, GozaApplication>
     */
    public function searchQuick(string $keyword, ?int $festivalEditionId = null, int $limit = 5): Collection;

    /**
     * @return array<string, int>
     */
    public function getSummaryCounts(?int $festivalEditionId = null): array;

    public function findById(int $id): ?GozaApplication;

    /**
     * 指定開催回の既取込外部CSV ID配列を返す
     *
     * @return array<int, string>
     */
    public function findExistingExternalCsvIds(int $festivalEditionId): array;

    public function generateNextApplicationCode(FestivalEdition $edition): string;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): GozaApplication;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(GozaApplication $application, array $data): GozaApplication;

    public function delete(GozaApplication $application): bool;

    /**
     * 指定開催回の承認済み申込一覧（セレクト表示・割当用）を取得
     *
     * @return Collection<int, GozaApplication>
     */
    public function getApprovedForEditionForSelect(int $festivalEditionId): Collection;

    /**
     * 指定開催回・運行日でまだブース・設備マスターに割り当てられていない承認済み申込件数を取得
     */
    public function countUnassignedApprovedForTimetable(int $timetableId, int $festivalEditionId): int;
}
