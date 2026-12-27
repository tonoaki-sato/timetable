<?php

namespace App\Repositories\Contracts;

use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Models\VisitorMapFacility;
use App\Models\VisitorMapSpot;
use Illuminate\Database\Eloquent\Collection;

interface VisitorMapRepositoryInterface
{
    /**
     * 開催回次・ステータスで絞り込んだ来場者マップ一覧を取得
     *
     * @return Collection<int, VisitorMap>
     */
    public function getFilteredWithCounts(?int $festivalEditionId = null, ?string $status = null): Collection;

    public function findById(int $id): ?VisitorMap;

    /**
     * エディタ・プレビュー・PDF用にカテゴリ/スポット/設備を一括ロードして取得
     */
    public function loadEditorAggregate(VisitorMap $visitorMap): VisitorMap;

    /**
     * 来場者マップを新規作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createMap(array $attributes): VisitorMap;

    /**
     * 来場者マップを更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateMap(VisitorMap $visitorMap, array $attributes): VisitorMap;

    /**
     * 来場者マップを削除
     */
    public function deleteMap(VisitorMap $visitorMap): void;

    /**
     * カテゴリを作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createCategory(VisitorMap $visitorMap, array $attributes): VisitorMapCategory;

    /**
     * カテゴリを更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateCategory(VisitorMapCategory $category, array $attributes): VisitorMapCategory;

    /**
     * カテゴリを削除
     */
    public function deleteCategory(VisitorMapCategory $category): void;

    /**
     * スポットを作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createSpot(VisitorMap $visitorMap, array $attributes): VisitorMapSpot;

    /**
     * スポットを更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateSpot(VisitorMapSpot $spot, array $attributes): VisitorMapSpot;

    /**
     * スポットを削除
     */
    public function deleteSpot(VisitorMapSpot $spot): void;

    /**
     * 2つのスポットの配置座標をスワップ
     */
    public function swapSpotPositions(VisitorMapSpot $first, VisitorMapSpot $second): void;

    /**
     * スポットのピン番号・表示順を一括適用
     *
     * @param  list<array{id: int, pin_number: int, display_order: int}>  $assignments
     */
    public function applySpotNumbers(VisitorMap $visitorMap, array $assignments): void;

    /**
     * 次の利用可能なピン番号を取得
     */
    public function getNextPinNumber(VisitorMap $visitorMap): int;

    /**
     * 施設アイコンを作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createFacility(VisitorMap $visitorMap, array $attributes): VisitorMapFacility;

    /**
     * 施設アイコンを更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateFacility(VisitorMapFacility $facility, array $attributes): VisitorMapFacility;

    /**
     * 施設アイコンを削除
     */
    public function deleteFacility(VisitorMapFacility $facility): void;

    /**
     * 指定カスタムアセットパスが他レコードで参照中か判定
     */
    public function isAssetPathUsed(string $relativePath, ?int $ignoreMapId = null): bool;
}
