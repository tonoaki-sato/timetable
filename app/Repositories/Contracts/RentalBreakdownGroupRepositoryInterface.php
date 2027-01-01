<?php

namespace App\Repositories\Contracts;

use App\Models\RentalBreakdownGroup;
use Illuminate\Database\Eloquent\Collection;

interface RentalBreakdownGroupRepositoryInterface
{
    /**
     * 指定開催回次のグループおよび所属ブース・設備マスター一式を取得
     *
     * @return Collection<int, RentalBreakdownGroup>
     */
    public function getForEdition(int $festivalEditionId): Collection;

    /**
     * 指定開催回次における「ブース・設備マスターID => 所属グループ情報」マップを取得
     *
     * @return array<int, array{group_id: int, label: string}>
     */
    public function getAssignedMasterGroupMap(int $festivalEditionId, ?int $excludeGroupId = null): array;

    /**
     * 指定開催回次で他にござ市自動対象グループが存在するか
     */
    public function existsAutoGozaGroup(int $festivalEditionId, ?int $excludeGroupId = null): bool;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): RentalBreakdownGroup;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(RentalBreakdownGroup $group, array $attributes): bool;

    public function delete(RentalBreakdownGroup $group): bool;

    public function getMaxDisplayOrder(int $festivalEditionId): int;

    /**
     * @param  array<int, int|string>  $orderedGroupIds
     */
    public function reorder(int $festivalEditionId, array $orderedGroupIds): int;

    /**
     * @param  list<array{booth_facility_master_id: int, is_visible: bool, custom_header_top: ?string, custom_header_bottom: ?string}>  $items
     */
    public function syncMasters(RentalBreakdownGroup $group, array $items): void;
}
