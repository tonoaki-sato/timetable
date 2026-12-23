<?php

namespace App\Presenters;

use App\DTOs\WorkspaceContextDTO;
use App\Enums\WorkspaceMode;
use App\Models\FestivalEdition;
use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class NavigationPresenter
{
    /**
     * @param  Collection<int, Timetable>  $navTimetables
     */
    public function __construct(
        protected Collection $navTimetables,
        protected ?Timetable $activeTimetable = null,
        protected ?WorkspaceContextDTO $workspaceContext = null,
    ) {}

    public function workspaceContext(): ?WorkspaceContextDTO
    {
        return $this->workspaceContext;
    }

    public function selectedTimetable(): ?Timetable
    {
        if ($this->workspaceContext !== null) {
            return $this->workspaceContext->timetable;
        }

        return $this->targetPrintTimetable();
    }

    public function selectedEdition(): ?FestivalEdition
    {
        return $this->workspaceContext?->edition;
    }

    /**
     * 選択中開催回次に属する運行日一覧を取得
     *
     * @return Collection<int, Timetable>
     */
    public function editionTimetables(): Collection
    {
        return $this->workspaceContext?->editionTimetables ?? collect();
    }

    public function workspaceMode(): WorkspaceMode
    {
        return $this->workspaceContext?->mode ?? WorkspaceMode::Planning;
    }

    public function isOperationsMode(): bool
    {
        return $this->workspaceMode() === WorkspaceMode::Operations;
    }

    /**
     * 幅広キャンバス画面（進行表・タイムライン・図面エディタ）では初期折りたたみとするか
     */
    public function shouldDefaultCollapseSidebar(): bool
    {
        return request()->routeIs('timetable.index')
            || request()->routeIs('site-maps.editor')
            || request()->routeIs('visitor-maps.editor')
            || request()->routeIs('visitor-maps.preview');
    }

    public function isPdfReportsGroupActive(): bool
    {
        return request()->routeIs('pdf-reports.*');
    }

    public function isMatrixGroupActive(): bool
    {
        return request()->routeIs('timetable.index')
            || request()->routeIs('timetables.show');
    }

    public function isTasksGroupActive(): bool
    {
        return request()->routeIs('tasks.*')
            || request()->routeIs('task-groups.*');
    }

    public function isAssignmentsGroupActive(): bool
    {
        return request()->routeIs('assignments.*');
    }

    public function isGozaRosterGroupActive(): bool
    {
        return request()->routeIs('goza.roster.*');
    }

    public function isVisitorMapsGroupActive(): bool
    {
        return request()->routeIs('visitor-maps.*');
    }

    public function isBoothFacilityMastersGroupActive(): bool
    {
        return request()->routeIs('booth-facility-masters.*');
    }

    public function isMapsGroupActive(): bool
    {
        return request()->routeIs('site-maps.*');
    }

    public function isGozaOpsGroupActive(): bool
    {
        return request()->routeIs('goza.checkin.*')
            || request()->routeIs('goza.incidents.*');
    }

    public function isGozaSummaryGroupActive(): bool
    {
        return request()->routeIs('goza.settlement.*');
    }

    public function isStaffMasterGroupActive(): bool
    {
        return request()->routeIs('staff.*')
            || request()->routeIs('organizations.*')
            || request()->routeIs('sections.*');
    }

    public function isVendorMasterGroupActive(): bool
    {
        return request()->routeIs('vendors.*')
            || request()->routeIs('goza.pricing.*');
    }

    public function isAssetMasterGroupActive(): bool
    {
        return request()->routeIs('equipments.*')
            || request()->routeIs('locations.*')
            || request()->routeIs('areas.*')
            || request()->routeIs('site-base-maps.*');
    }

    public function isSystemMasterGroupActive(): bool
    {
        return request()->routeIs('festival-editions.*')
            || request()->routeIs('timetables.index')
            || request()->routeIs('users.*');
    }

    /**
     * 選択中またはデフォルト運行計画を取得
     */
    public function targetPrintTimetable(): ?Timetable
    {
        if ($this->activeTimetable) {
            return $this->activeTimetable;
        }

        if ($this->workspaceContext?->timetable) {
            return $this->workspaceContext->timetable;
        }

        $active = $this->navTimetables->firstWhere('status', 'active');
        if ($active) {
            return $active;
        }

        if ($this->navTimetables->isEmpty()) {
            return null;
        }

        $now = Carbon::now();

        return $this->navTimetables->sortBy(function (Timetable $t) use ($now): int {
            $targetDateStr = $t->target_date?->format('Y-m-d') ?? (string) $t->target_date;
            $startDateTime = Carbon::parse($targetDateStr.' '.$t->start_time);
            $endDateTime = Carbon::parse($targetDateStr.' '.$t->end_time);

            if ($t->status === 'active' || ($now->gte($startDateTime) && $now->lte($endDateTime))) {
                return 0;
            }

            return min(
                (int) abs($now->diffInSeconds($startDateTime, false)),
                (int) abs($now->diffInSeconds($endDateTime, false))
            );
        })->first();
    }
}
