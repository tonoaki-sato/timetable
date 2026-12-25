<?php

namespace App\Repositories\Contracts;

use App\DTOs\Goza\GozaApplicationFilterDTO;
use App\DTOs\Goza\GozaRosterFilterDTO;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface GozaApplicationRepositoryInterface
{
    public function paginate(GozaApplicationFilterDTO $filter): LengthAwarePaginator;

    /**
     * 指定開催回次の申込一覧（出店者付き）を取得
     *
     * @return Collection<int, GozaApplication>
     */
    public function getForEdition(int $editionId): Collection;

    /**
     * 絞り込み条件・ソート順を反映した PDF 出力用全件取得
     *
     * @return Collection<int, GozaApplication>
     */
    public function getForPdfExport(GozaApplicationFilterDTO $filter): Collection;

    /**
     * 出店・機材・料金一覧（名簿）用の全件取得
     *
     * @return Collection<int, GozaApplication>
     */
    public function getForRoster(GozaRosterFilterDTO $filter, bool $includeSensitive = false): Collection;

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

    /**
     * ダッシュボードのござ市運営カード集計値を取得
     *
     * @return array{total: int, approved: int, pending_review: int, unconfirmed: int, pending_notification: int}
     */
    public function getOperationsCardCounts(int $festivalEditionId): array;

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
}
