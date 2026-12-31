<?php

namespace App\Repositories\Contracts;

use App\Enums\PdfReportKey;
use App\Models\EditionPdfSnapshot;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

interface EditionPdfSnapshotRepositoryInterface
{
    /**
     * 指定開催回次のスナップショット一覧を取得
     *
     * @return EloquentCollection<int, EditionPdfSnapshot>
     */
    public function getForEdition(
        int $festivalEditionId,
        ?string $category = null,
        ?string $batchKey = null,
        ?string $search = null,
    ): EloquentCollection;

    /**
     * 帳票キー × 対象種別 × 対象ID ごとの最新スナップショットを取得
     *
     * @return EloquentCollection<int, EditionPdfSnapshot>
     */
    public function getLatestByReportAndTargetForEdition(int $festivalEditionId): EloquentCollection;

    /**
     * 帳票キー × 対象種別 × 対象ID ごとの保存件数を取得
     *
     * @return array<string, int>
     */
    public function countByReportAndTargetForEdition(int $festivalEditionId): array;

    /**
     * 一括保存パック（batch_key単位）一覧を取得
     *
     * @return Collection<int, array{batch_key: string, version_label: string, count: int, created_at_label: string}>
     */
    public function getDistinctBatchesForEdition(int $festivalEditionId): Collection;

    /**
     * 開催回次別スナップショットのサマリー集計
     *
     * @return array{total: int, locked: int, latest: ?EditionPdfSnapshot}
     */
    public function getSummaryForEdition(int $festivalEditionId): array;

    /**
     * 開催回次に属する全スナップショットの保存ディスク・パス一覧を取得
     *
     * @return array<int, array{disk: string, path: string}>
     */
    public function getAllStoragePathsForEdition(int $festivalEditionId): array;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): EditionPdfSnapshot;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(EditionPdfSnapshot $snapshot, array $attributes): bool;

    public function delete(EditionPdfSnapshot $snapshot): bool;

    /**
     * 指定帳票キーに一致する全開催回次スナップショット件数を取得
     */
    public function countByReportKey(PdfReportKey $reportKey): int;
}
