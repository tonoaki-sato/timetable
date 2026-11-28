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
        return $this->workspaceContext?->timetable ?? $this->targetPrintTimetable();
    }

    public function selectedEdition(): ?FestivalEdition
    {
        return $this->workspaceContext?->edition;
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
            || request()->routeIs('timetables.lane-timeline')
            || request()->routeIs('timetables.staff-timeline')
            || request()->routeIs('timetables.logistics-timeline')
            || request()->routeIs('timetables.site-maps.*')
            || request()->routeIs('timetables.cone-maps.*');
    }

    /**
     * 1. ホーム・司令塔ワークスペースがアクティブか判定
     */
    public function isHomeWorkspaceActive(): bool
    {
        return request()->routeIs('dashboard*')
            || request()->routeIs('calendar.*')
            || request()->routeIs('schedules.*');
    }

    /**
     * 2. 運行・人員ワークスペースがアクティブか判定
     */
    public function isOperationsWorkspaceActive(): bool
    {
        return request()->routeIs('timetable.index')
            || request()->routeIs('timetables.index')
            || request()->routeIs('timetables.show')
            || request()->routeIs('timetables.lane-timeline')
            || request()->routeIs('lane-timeline.*')
            || request()->routeIs('timetables.staff-timeline')
            || request()->routeIs('timetables.logistics-timeline')
            || request()->routeIs('logistics-timeline.*')
            || request()->routeIs('timetables.lanes.*')
            || request()->routeIs('timetable-lanes.*')
            || request()->routeIs('timetables.tasks.*')
            || request()->routeIs('timetable-tasks.*')
            || request()->routeIs('timetables.assignments')
            || request()->routeIs('assignments.*')
            || request()->routeIs('timetables.logistics.*')
            || request()->routeIs('logistics.*')
            || request()->routeIs('lane-requests.*');
    }

    /**
     * 3. ござ市・会場ワークスペースがアクティブか判定
     */
    public function isGozaWorkspaceActive(): bool
    {
        return request()->routeIs('goza.*')
            || request()->routeIs('timetables.goza.*')
            || request()->routeIs('timetables.layouts.*')
            || request()->routeIs('timetables.site-maps.*')
            || request()->routeIs('timetables.cone-maps.*');
    }

    /**
     * 4. リソース・設定ワークスペースがアクティブか判定
     */
    public function isResourceWorkspaceActive(): bool
    {
        return request()->routeIs('staff.*')
            || request()->routeIs('organizations.*')
            || request()->routeIs('vendors.*')
            || request()->routeIs('equipments.*')
            || request()->routeIs('equipment-patterns.*')
            || request()->routeIs('locations.*')
            || request()->routeIs('location-types.*')
            || request()->routeIs('lanes.*')
            || request()->routeIs('layout-areas.*')
            || request()->routeIs('site-base-maps.*')
            || request()->routeIs('festival-editions.*')
            || request()->routeIs('users.*')
            || request()->routeIs('manual.*')
            || request()->routeIs('presentation.*')
            || request()->routeIs('profile');
    }

    /**
     * 登録されている運行計画が存在するか判定
     */
    public function hasTimetables(): bool
    {
        return $this->selectedTimetable() !== null || $this->navTimetables->isNotEmpty();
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

    /**
     * 搬出入計画メニューがアクティブか判定
     */
    public function isLogisticsPlansActive(): bool
    {
        return (request()->routeIs('logistics.*') || request()->routeIs('timetables.logistics.*'))
            && ! request()->routeIs('*print*');
    }

    /**
     * 搬出入タイムラインメニューがアクティブか判定
     */
    public function isLogisticsTimelineActive(): bool
    {
        return request()->routeIs('logistics-timeline.*') || request()->routeIs('timetables.logistics-timeline');
    }

    /**
     * 指定の運行計画が現在進行表で表示中のものか判定
     */
    public function isCurrentTimetable(Timetable $timetable): bool
    {
        if (! request()->routeIs('timetable.index')) {
            return false;
        }

        if (request('timetable_id') == $timetable->id) {
            return true;
        }

        return ! request('timetable_id') && $this->targetPrintTimetable()?->id == $timetable->id;
    }
}
