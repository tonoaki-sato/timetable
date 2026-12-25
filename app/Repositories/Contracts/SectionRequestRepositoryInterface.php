<?php

namespace App\Repositories\Contracts;

use App\Models\SectionRequest;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

interface SectionRequestRepositoryInterface
{
    /**
     * 指定実施日における未完了の現場要請一覧を取得
     *
     * @return Collection<int, SectionRequest>
     */
    public function getPendingForDate(Carbon|string $date, int $limit = 6): Collection;

    /**
     * 指定実施日の人員応援要請（pending / approved）一覧を取得
     *
     * @return Collection<int, SectionRequest>
     */
    public function getPendingStaffingForDate(Carbon|string $date): Collection;

    /**
     * 指定実施日・担当班ID群の要請一覧を取得
     *
     * @param  array<int, int>  $sectionIds
     * @return Collection<int, SectionRequest>
     */
    public function getForDateAndSectionIds(Carbon|string $date, array $sectionIds): Collection;

    /**
     * IDで現場要請を取得
     */
    public function findById(int $id): ?SectionRequest;

    /**
     * 新規要請を作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): SectionRequest;

    /**
     * 要請を更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(SectionRequest $sectionRequest, array $attributes): bool;

    /**
     * 全日程における未完了の現場要請総数を取得
     */
    public function countPendingGlobal(): int;

    /**
     * 指定実施日における未完了の現場要請総数を取得
     */
    public function countPendingForDate(Carbon|string $date): int;

    /**
     * 全日程における直近の未完了現場要請一覧を取得
     *
     * @return Collection<int, SectionRequest>
     */
    public function getRecentPendingGlobal(int $limit = 8): Collection;
}
