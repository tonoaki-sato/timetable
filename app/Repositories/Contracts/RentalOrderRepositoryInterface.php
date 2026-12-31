<?php

namespace App\Repositories\Contracts;

use App\Models\FestivalEdition;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
use Illuminate\Database\Eloquent\Collection;

interface RentalOrderRepositoryInterface
{
    public function findByEdition(FestivalEdition $edition): ?RentalOrder;

    public function firstOrCreateForEdition(FestivalEdition $edition, ?int $userId = null): RentalOrder;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateOrder(RentalOrder $order, array $attributes): bool;

    /**
     * コピー元となり得る過去回次一覧を取得
     *
     * @return Collection<int, FestivalEdition>
     */
    public function getCloneSourceEditions(int $excludeEditionId): Collection;

    /**
     * @param  array<int, string>|string|null  $lineType
     */
    public function getMaxLineDisplayOrder(RentalOrder $order, array|string|null $lineType = null): int;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createLine(RentalOrder $order, array $attributes): RentalOrderLine;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateLine(RentalOrderLine $line, array $attributes): bool;

    public function deleteLine(RentalOrderLine $line): bool;

    /**
     * 明細行の表示順を一括更新
     *
     * @param  array<int, int|string>  $orderedLineIds
     */
    public function reorderLines(RentalOrder $order, array $orderedLineIds, string $group): int;
}
