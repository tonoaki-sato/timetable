<?php

namespace App\Repositories\Contracts;

use App\DTOs\GozaApplicationFilterDTO;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface GozaApplicationRepositoryInterface
{
    public function paginate(GozaApplicationFilterDTO $filter): LengthAwarePaginator;

    /**
     * グローバル検索用のクイック検索
     *
     * @return Collection<int, GozaApplication>
     */
    public function searchQuick(string $keyword, ?int $festivalEditionId = null, int $limit = 5): Collection;

    /**
     * @return array<string, int>
     */
    public function getSummaryCounts(?int $festivalEditionId = null): array;

    public function findById(int $id): ?GozaApplication;

    /**
     * 指定開催回の既取込外部CSV ID配列を返す
     *
     * @return array<int, string>
     */
    public function findExistingExternalCsvIds(int $festivalEditionId): array;

    public function generateNextApplicationCode(FestivalEdition $edition): string;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): GozaApplication;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(GozaApplication $application, array $data): GozaApplication;

    public function delete(GozaApplication $application): bool;
}
