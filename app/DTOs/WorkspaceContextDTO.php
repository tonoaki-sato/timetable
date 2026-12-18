<?php

namespace App\DTOs;

use App\Enums\WorkspaceMode;
use App\Models\FestivalEdition;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Collection;

/**
 * アプリ全体で共有する選択中コンテキスト（開催回次 × 当該回次の運行日 × モード）
 */
readonly class WorkspaceContextDTO
{
    /**
     * @param  Collection<int, FestivalEdition>  $editions
     * @param  Collection<int, Timetable>  $editionTimetables
     */
    public function __construct(
        public ?FestivalEdition $edition,
        public ?Timetable $timetable,
        public WorkspaceMode $mode,
        public bool $isAutoOperationsDay,
        public Collection $editions,
        public Collection $editionTimetables,
    ) {}

    public function hasMultipleEditionTimetables(): bool
    {
        return $this->editionTimetables->count() > 1;
    }

    public function isOperationsMode(): bool
    {
        return $this->mode === WorkspaceMode::Operations;
    }

    public function isPlanningMode(): bool
    {
        return $this->mode === WorkspaceMode::Planning;
    }
}
