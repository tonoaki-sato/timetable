<?php

namespace App\Services;

use App\Models\FestivalEdition;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class FestivalEditionService
{
    public function __construct(
        protected FestivalEditionRepositoryInterface $festivalEditionRepository
    ) {}

    /**
     * 全開催回次一覧を取得
     *
     * @return Collection<int, FestivalEdition>
     */
    public function getAllWithCounts(): Collection
    {
        return $this->festivalEditionRepository->getAllWithCounts();
    }

    /**
     * 新規開催回次を登録
     *
     * @param  array<string, mixed>  $data
     */
    public function createEdition(array $data): FestivalEdition
    {
        return $this->festivalEditionRepository->create($data);
    }

    /**
     * 開催回次を更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateEdition(FestivalEdition $edition, array $data): FestivalEdition
    {
        return $this->festivalEditionRepository->update($edition, $data);
    }

    /**
     * 開催回次を削除
     */
    public function deleteEdition(FestivalEdition $edition): bool
    {
        return $this->festivalEditionRepository->delete($edition);
    }
}
