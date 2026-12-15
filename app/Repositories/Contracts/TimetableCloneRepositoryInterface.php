<?php

namespace App\Repositories\Contracts;

use App\Models\BoothFacilityMaster;
use App\Models\SiteMapPlacement;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use Illuminate\Database\Eloquent\Collection;

interface TimetableCloneRepositoryInterface
{
    /**
     * 複製元の担当班編成一覧を固定スタッフ付きで取得
     *
     * @return Collection<int, TimetableLane>
     */
    public function getLanesWithFixedStaff(int $timetableId): Collection;

    /**
     * 複製先の日別担当班編成を作成し、必要に応じて固定スタッフを同期
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>  $fixedStaffIds
     */
    public function createTimetableLane(array $attributes, array $fixedStaffIds = []): TimetableLane;

    /**
     * 複製先の日別担当班編成に親班IDを設定（2パス目処理用）
     */
    public function updateTimetableLaneParent(TimetableLane $timetableLane, int $parentTimetableLaneId): void;

    /**
     * 複製元の作業タスク一覧を取得
     *
     * @return Collection<int, TimetableTask>
     */
    public function getTasks(int $timetableId): Collection;

    /**
     * 複製先の作業タスクを作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createTimetableTask(array $attributes): TimetableTask;

    /**
     * 複製元のブース・設備マスター一覧（資機材・ござ市割当付き）を取得
     *
     * @return Collection<int, BoothFacilityMaster>
     */
    public function getBoothFacilityMasters(int $timetableId): Collection;

    /**
     * 複製先のブース・設備マスターを作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createBoothFacilityMaster(array $attributes): BoothFacilityMaster;

    /**
     * 複製元の白地図配置オブジェクト一覧を取得
     *
     * @return Collection<int, SiteMapPlacement>
     */
    public function getSiteMapPlacements(int $timetableId, ?int $siteMapId = null): Collection;

    /**
     * 白地図配置オブジェクト配列をチャンク単位で一括挿入
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function insertSiteMapPlacements(array $rows): void;
}
