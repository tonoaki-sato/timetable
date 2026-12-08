<?php

namespace App\DTOs\Timetable;

use App\Models\TimetableLane;
use App\Models\TimetableTask;

/**
 * 進行表マトリックス（Web / PDF共通）の1列分の構造・表示定義を保持するDTO
 */
readonly class MatrixColumnDTO
{
    /**
     * @param  list<int>  $sourceLaneIds
     * @param  list<TimetableLane>  $mergedLanes
     */
    public function __construct(
        public string $key,
        public string $columnType,
        public string $groupKey,
        public string $groupTitle,
        public string $groupIcon,
        public string $groupMatrixIcon,
        public string $groupLeadShortName,
        public string $groupPdfLeadSuffix,
        public bool $hasGroupSpan,
        public string $title,
        public string $icon,
        public string $matrixIcon,
        public string $leadShortName,
        public string $pdfLeadSuffix,
        public TimetableLane $primaryLane,
        public array $sourceLaneIds,
        public array $mergedLanes,
        public ?int $groupParentLaneId = null,
    ) {}

    /**
     * 個別時間帯の集約列か判定
     */
    public function isAggregateColumn(): bool
    {
        return $this->columnType === 'time_slot_aggregate';
    }

    /**
     * タスクカード上部に元の役割バッジを表示すべきか判定
     */
    public function showsLaneBadgeOnTask(TimetableTask $task): bool
    {
        return $this->isAggregateColumn() && $task->timetableLane !== null;
    }
}
