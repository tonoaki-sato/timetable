<?php

namespace App\Actions\Lane;

use App\Models\FestivalEdition;
use App\Repositories\Contracts\EditionLaneRepositoryInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class CopyEditionLanesAction
{
    public function __construct(
        protected EditionLaneRepositoryInterface $editionLaneRepository,
    ) {}

    /**
     * 過去の開催回次から担当班体制（および任意で班長・固定メンバー）をコピーする
     *
     * @return array{copied_count: int, skipped_count: int}
     */
    public function execute(FestivalEdition $source, FestivalEdition $target, bool $copyStaff = true): array
    {
        if ((int) $source->id === (int) $target->id) {
            throw new DomainException('コピー元とコピー先に同じ開催回次は指定できません。');
        }

        return DB::transaction(function () use ($source, $target, $copyStaff): array {
            $sourceLanes = $this->editionLaneRepository->getForEdition($source);
            $existingLaneIds = $target->editionLanes()
                ->pluck('lane_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $copiedCount = 0;
            $skippedCount = 0;

            foreach ($sourceLanes as $sourceLane) {
                if (in_array((int) $sourceLane->lane_id, $existingLaneIds, true)) {
                    $skippedCount++;

                    continue;
                }

                $newLane = $this->editionLaneRepository->create($target, [
                    'lane_id' => $sourceLane->lane_id,
                    'lead_staff_id' => $copyStaff ? $sourceLane->lead_staff_id : null,
                    'notes' => $sourceLane->notes,
                ]);

                if ($copyStaff) {
                    $staffIds = $sourceLane->fixedStaff
                        ->pluck('id')
                        ->map(static fn ($id): int => (int) $id)
                        ->all();

                    if ($newLane->lead_staff_id !== null && ! in_array((int) $newLane->lead_staff_id, $staffIds, true)) {
                        $staffIds[] = (int) $newLane->lead_staff_id;
                    }

                    if ($staffIds !== []) {
                        $this->editionLaneRepository->syncFixedStaff($newLane, array_values(array_unique($staffIds)));
                    }
                }

                $copiedCount++;
            }

            return [
                'copied_count' => $copiedCount,
                'skipped_count' => $skippedCount,
            ];
        });
    }
}
