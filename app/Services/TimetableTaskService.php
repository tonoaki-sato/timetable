<?php

namespace App\Services;

use App\DTOs\TimetableTask\CreateCommonTimetableTaskDTO;
use App\Enums\TimetableTaskType;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use App\Repositories\Contracts\TimetableLaneRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Repositories\Contracts\TimetableTaskRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TimetableTaskService
{
    public function __construct(
        protected TimetableTaskRepositoryInterface $taskRepository,
        protected TimetableLaneRepositoryInterface $timetableLaneRepository,
        protected TimetableRepositoryInterface $timetableRepository,
    ) {}

    /**
     * IDによる運行日別担当班編成の取得
     */
    public function findTimetableLaneById(int $timetableLaneId): ?TimetableLane
    {
        return $this->timetableLaneRepository->findById($timetableLaneId);
    }

    /**
     * 運行日別作業タスク管理画面用データの取得
     *
     * @return array<string, mixed>
     */
    public function getTasksIndexViewData(Timetable $timetable, ?int $initialLaneId = null): array
    {
        $this->timetableRepository->loadForTasksIndex($timetable);

        $orderedLanes = TimetableLaneService::orderIntoTree($timetable->timetableLanes);
        $laneTreeOrderMap = [];
        $suggestedStartTimeByLane = [];
        $laneIdSet = [];

        foreach ($orderedLanes as $index => $lane) {
            $laneTreeOrderMap[(int) $lane->id] = $index;
            $laneIdSet[(int) $lane->id] = true;
            $suggestedStartTimeByLane[(int) $lane->id] = $lane->presenter()->suggestedStartTime();
        }

        // 時系列順（開始時刻 → 終了時刻 → ID）でフラット化
        $tasks = $orderedLanes
            ->flatMap(fn (TimetableLane $lane) => $lane->tasks)
            ->sortBy([
                fn (TimetableTask $a, TimetableTask $b): int => strcmp((string) $a->start_time, (string) $b->start_time),
                fn (TimetableTask $a, TimetableTask $b): int => strcmp((string) $a->end_time, (string) $b->end_time),
                fn (TimetableTask $a, TimetableTask $b): int => $a->id <=> $b->id,
            ])
            ->values();

        $totalTasksCount = $tasks->count();
        $fullDayTasksCount = $tasks->filter(fn (TimetableTask $task): bool => ! ($task->timetableLane?->isTimeSlot() ?? false))->count();
        $timeSlotTasksCount = $totalTasksCount - $fullDayTasksCount;
        $totalRequiredPeopleCount = (int) $tasks->sum('required_people_count');

        $resolvedInitialLaneId = ($initialLaneId !== null && isset($laneIdSet[$initialLaneId]))
            ? $initialLaneId
            : null;

        return [
            'timetable' => $timetable,
            'timetableLanes' => $orderedLanes,
            'tasks' => $tasks,
            'laneTreeOrderMap' => $laneTreeOrderMap,
            'suggestedStartTimeByLane' => $suggestedStartTimeByLane,
            'initialLaneId' => $resolvedInitialLaneId,
            'totalTasksCount' => $totalTasksCount,
            'fullDayTasksCount' => $fullDayTasksCount,
            'timeSlotTasksCount' => $timeSlotTasksCount,
            'totalRequiredPeopleCount' => $totalRequiredPeopleCount,
        ];
    }

    /**
     * 単一作業タスクの新規登録
     *
     * @param  array<string, mixed>  $data
     */
    public function createTask(array $data): TimetableTask
    {
        return DB::transaction(function () use ($data): TimetableTask {
            $attributes = $this->normalizeTaskAttributesForLane($data);

            $task = $this->taskRepository->create($attributes);

            return $task->fresh(['timetableLane.lane', 'timetableLane.leadStaff', 'timetableLane.parentTimetableLane.lane']) ?? $task;
        });
    }

    /**
     * 単一タスクの更新（同一運行日内での担当班移動・個別時間帯スポット正規化対応）
     *
     * @param  array<string, mixed>  $data
     */
    public function updateTask(TimetableTask $task, array $data): TimetableTask
    {
        return DB::transaction(function () use ($task, $data): TimetableTask {
            $targetLaneId = (int) ($data['timetable_lane_id'] ?? $task->timetable_lane_id);
            $attributes = $this->normalizeTaskAttributesForLane($data, $targetLaneId);

            $this->taskRepository->update($task, $attributes);

            return $task->fresh(['timetableLane.lane', 'timetableLane.leadStaff', 'timetableLane.parentTimetableLane.lane']) ?? $task;
        });
    }

    /**
     * 指定された複数の日別担当班編成へ共通タスクを一括作成する
     *
     * @return Collection<int, TimetableTask>
     */
    public function createCommonTasksForLanes(CreateCommonTimetableTaskDTO $dto): Collection
    {
        return DB::transaction(function () use ($dto): Collection {
            $timetableLanes = $this->timetableLaneRepository->getByIdsWithFixedStaff($dto->timetableId, $dto->timetableLaneIds);
            if ($timetableLanes->isEmpty()) {
                return new Collection;
            }

            $baseAttributes = $dto->toTaskAttributes();
            $attributesList = [];
            foreach ($timetableLanes as $timetableLane) {
                $laneTaskType = $timetableLane->isTimeSlot()
                    ? TimetableTaskType::Spot->value
                    : $dto->taskType;

                $attributesList[] = array_merge($baseAttributes, [
                    'timetable_lane_id' => $timetableLane->id,
                    'task_type' => $laneTaskType,
                ]);
            }

            return $this->taskRepository->createMany($attributesList);
        });
    }

    /**
     * タスクの削除
     */
    public function deleteTask(TimetableTask $task): bool
    {
        return $this->taskRepository->delete($task);
    }

    /**
     * 対象班の稼働区分に応じてタスク種別（個別時間帯は常にspot）を正規化
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeTaskAttributesForLane(array $data, ?int $fallbackLaneId = null): array
    {
        $attributes = $data;

        $laneId = (int) ($attributes['timetable_lane_id'] ?? $fallbackLaneId ?? 0);
        if ($laneId > 0) {
            $lane = $this->timetableLaneRepository->findById($laneId);
            if ($lane !== null && $lane->isTimeSlot()) {
                $attributes['task_type'] = TimetableTaskType::Spot->value;
            }
        }

        return $attributes;
    }
}
