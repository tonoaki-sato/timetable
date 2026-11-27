<?php

namespace App\View\Components;

use App\Models\Timetable;
use App\Services\TimetableService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class TimetableContextBar extends Component
{
    /**
     * @var Collection<int, Timetable>
     */
    public Collection $timetablesList;

    /**
     * @var Collection<int, Timetable>
     */
    public Collection $completedTimetablesList;

    public function __construct(
        TimetableService $timetableService,
        public ?Timetable $timetable = null,
        public string $active = 'matrix',
    ) {
        $this->timetablesList = $timetableService->getSelectableTimetables();
        $this->completedTimetablesList = $timetableService->getCompletedTimetables();
    }

    /**
     * 指定したタイムテーブルに対する現在のタブに応じた遷移先URLを取得
     */
    public function targetRouteFor(Timetable $tt): string
    {
        return match ($this->active) {
            'lanes' => route('timetables.lanes.index', $tt),
            'tasks' => route('timetables.tasks.index', $tt),
            'lane-timeline' => route('timetables.lane-timeline', $tt),
            'assignments' => route('timetables.assignments', $tt),
            'timeline' => route('timetables.staff-timeline', $tt),
            'logistics' => route('timetables.logistics.index', $tt),
            'logistics-timeline' => route('timetables.logistics-timeline', $tt),
            'layouts' => route('timetables.layouts.index', $tt),
            'layouts-booths' => route('timetables.layouts.booths', $tt),
            'site-maps' => route('timetables.site-maps.editor', $tt),
            'cone-maps' => route('timetables.cone-maps.editor', $tt),
            'goza-extinguishers' => route('timetables.goza.extinguishers.index', $tt),
            'goza-checkin' => route('timetables.goza.checkin.index', $tt),
            'goza-setup-patrol' => route('timetables.goza.setup-patrol.index', $tt),
            'goza-incidents' => route('timetables.goza.incidents.index', $tt),
            'show' => route('timetables.show', $tt),
            default => route('timetable.index', ['timetable_id' => $tt->id]),
        };
    }

    /**
     * 指定したナビゲーショングループが現在アクティブか判定
     */
    public function isGroupActive(string $group): bool
    {
        return match ($group) {
            'operations' => in_array($this->active, ['matrix', 'lane-timeline', 'timeline', 'logistics-timeline'], true),
            'planning' => in_array($this->active, ['lanes', 'tasks', 'assignments', 'logistics'], true),
            'layouts' => in_array($this->active, ['layouts', 'layouts-booths', 'site-maps', 'cone-maps'], true),
            'goza' => in_array($this->active, ['goza-extinguishers', 'goza-checkin', 'goza-setup-patrol', 'goza-incidents'], true),
            default => $this->active === $group,
        };
    }

    public function render(): View
    {
        return view('components.timetable-context-bar');
    }
}
