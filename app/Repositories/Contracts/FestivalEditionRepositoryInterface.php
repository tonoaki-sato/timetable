<?php

namespace App\Repositories\Contracts;

use App\Models\FestivalEdition;
use Illuminate\Database\Eloquent\Collection;

interface FestivalEditionRepositoryInterface
{
    /**
     * 全開催回次を取得（開催年降順・運行日程件数・申込件数付き）
     *
     * @return Collection<int, FestivalEdition>
     */
    public function getAllWithCounts(): Collection;

    /**
     * IDで開催回次を取得
     */
    public function findById(int $id): ?FestivalEdition;

    /**
     * IDで開催回次を取得（存在しない場合は例外）
     */
    public function findByIdOrFail(int $id): FestivalEdition;

    /**
     * 新規開催回次を登録
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): FestivalEdition;

    /**
     * 開催回次を更新
     *
     * @param  array<string, mixed>  $data
     */
    public function update(FestivalEdition $edition, array $data): FestivalEdition;

    /**
     * 開催回次を削除
     */
    public function delete(FestivalEdition $edition): bool;
}
