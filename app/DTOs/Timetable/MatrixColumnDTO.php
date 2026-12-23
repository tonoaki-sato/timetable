<?php

namespace App\DTOs\Timetable;

use App\Models\Section;
use App\Models\Task;

/**
 * 進行表マトリックス（Web / PDF共通）の1列分の構造・表示定義を保持するDTO
 */
readonly class MatrixColumnDTO
{
    /**
     * @param  list<int>  $sourceSectionIds
     * @param  list<Section>  $mergedSections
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
        public Section $primarySection,
        public array $sourceSectionIds,
        public array $mergedSections,
        public ?int $groupParentSectionId = null,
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
    public function showsSectionBadgeOnTask(Task $task): bool
    {
        return $this->isAggregateColumn() && $task->taskGroup?->section !== null;
    }
}
