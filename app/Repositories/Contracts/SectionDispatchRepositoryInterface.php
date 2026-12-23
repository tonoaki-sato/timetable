<?php

namespace App\Repositories\Contracts;

use App\Models\SectionDispatch;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

interface SectionDispatchRepositoryInterface
{
    /**
     * 指定実施日の応援派遣履歴一覧を取得
     *
     * @return Collection<int, SectionDispatch>
     */
    public function getForDate(Carbon|string $date): Collection;

    /**
     * 指定実施日の現在応援派遣中一覧を取得
     *
     * @return Collection<int, SectionDispatch>
     */
    public function getActiveForDate(Carbon|string $date): Collection;

    /**
     * 指定実施日・指定スタッフの現在応援派遣中レコードを取得
     */
    public function findActiveForStaffOnDate(Carbon|string $date, int $staffId): ?SectionDispatch;

    /**
     * 指定開催回次内で指定スタッフが未帰任の応援派遣中か判定
     */
    public function hasActiveForStaffInEdition(int $festivalEditionId, int $staffId, ?int $sourceSectionId = null): bool;

    /**
     * 指定実施日に応援派遣中のユニークスタッフID一覧を取得
     *
     * @return array<int, int>
     */
    public function getActiveDispatchedStaffIdsForDate(Carbon|string $date): array;

    /**
     * 指定実施日の現在応援派遣中件数を取得
     */
    public function countActiveForDate(Carbon|string $date): int;

    /**
     * 応援派遣レコードを作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): SectionDispatch;

    /**
     * 応援派遣を帰任済みに更新
     */
    public function markReturned(SectionDispatch $dispatch, Carbon $returnedAt): bool;
}
