<?php

namespace App\Repositories\Contracts;

use App\DTOs\EquipmentFilterDTO;
use App\Models\Equipment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface EquipmentRepositoryInterface
{
    /**
     * フィルター条件に基づいてページネーション付きで資機材一覧を取得
     */
    public function getPaginated(EquipmentFilterDTO $filter, int $perPage = EquipmentFilterDTO::PER_PAGE): LengthAwarePaginator;

    /**
     * 所有区分ごとの統計件数を取得
     *
     * @return array{total: int, committee: int, rental: int, personal: int}
     */
    public function getCountsByType(): array;

    /**
     * 資機材の総登録数を取得
     */
    public function getTotalCount(): int;

    /**
     * 全資機材一覧を取得（デフォルト順: type → name → id）
     *
     * @return Collection<int, Equipment>
     */
    public function getAllOrdered(): Collection;

    /**
     * レンタル区分の全資機材一覧を取得（現行単価・改定履歴付き、デフォルト順）
     *
     * @return Collection<int, Equipment>
     */
    public function getRentalOrdered(): Collection;

    /**
     * グローバル検索用のクイック検索
     *
     * @return Collection<int, Equipment>
     */
    public function searchQuick(string $keyword, int $limit = 5): Collection;

    /**
     * IDで資機材を取得（最新レンタル単価付き）
     */
    public function findByIdWithLatestRentalPrice(int $id): ?Equipment;

    /**
     * 新規資機材を作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Equipment;

    /**
     * 資機材を更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Equipment $equipment, array $attributes): bool;

    /**
     * 資機材を削除
     */
    public function delete(Equipment $equipment): bool;
}
