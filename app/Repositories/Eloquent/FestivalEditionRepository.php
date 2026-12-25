<?php

namespace App\Repositories\Eloquent;

use App\Models\FestivalEdition;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class FestivalEditionRepository implements FestivalEditionRepositoryInterface
{
    #[Override]
    public function getAllWithCounts(): Collection
    {
        return FestivalEdition::query()
            ->with(['timetables' => fn ($q) => $q->orderBy('target_date')])
            ->withCount(['timetables'])
            ->orderedDesc()
            ->get();
    }

    #[Override]
    public function findById(int $id): ?FestivalEdition
    {
        return FestivalEdition::with(['timetables'])->find($id);
    }

    #[Override]
    public function findByIdOrFail(int $id): FestivalEdition
    {
        return FestivalEdition::with(['timetables'])->findOrFail($id);
    }

    #[Override]
    public function create(array $data): FestivalEdition
    {
        return FestivalEdition::create($data);
    }

    #[Override]
    public function update(FestivalEdition $edition, array $data): FestivalEdition
    {
        $edition->update($data);

        return $edition->fresh();
    }

    #[Override]
    public function delete(FestivalEdition $edition): bool
    {
        return (bool) $edition->delete();
    }
}
