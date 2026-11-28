<?php

namespace App\DTOs;

use App\Enums\WorkspaceMode;
use App\Models\FestivalEdition;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Collection;

/**
 * アプリ全体で共有する選択中コンテキスト（回次 × 運行日 × モード）
 */
readonly class WorkspaceContextDTO
{
    /**
     * @param  Collection<int, FestivalEdition>  $editions
     * @param  Collection<int, Timetable>  $activeTimetables
     * @param  Collection<int, Timetable>  $completedTimetables
     */
    public function __construct(
        public ?FestivalEdition $edition,
        public ?Timetable $timetable,
        public WorkspaceMode $mode,
        public bool $isAutoOperationsDay,
        public Collection $editions,
        public Collection $activeTimetables,
        public Collection $completedTimetables,
    ) {}

    public function isOperationsMode(): bool
    {
        return $this->mode === WorkspaceMode::Operations;
    }

    public function isPlanningMode(): bool
    {
        return $this->mode === WorkspaceMode::Planning;
    }
}
