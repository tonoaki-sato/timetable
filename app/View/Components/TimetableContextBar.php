<?php

namespace App\View\Components;

use App\Models\Timetable;
use App\Services\WorkspaceContextService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class TimetableContextBar extends Component
{
    /**
     * @param  Collection<int, Timetable>|null  $siblingTimetables
     */
    public function __construct(
        public ?Timetable $timetable = null,
        public string $active = 'matrix',
        public ?Collection $siblingTimetables = null,
    ) {}

    /**
     * 同一開催回次に属する運行日一覧（開催日昇順）を取得
     *
     * @return Collection<int, Timetable>
     */
    public function switcherTimetables(): Collection
    {
        if ($this->timetable === null) {
            return collect();
        }

        if ($this->siblingTimetables !== null) {
            return $this->siblingTimetables;
        }

        return app(WorkspaceContextService::class)->getSiblingTimetables($this->timetable);
    }

    /**
     * 指定運行日へ現在画面（active）のまま切り替える遷移先URLを生成
     */
    public function urlForTimetable(Timetable $target): string
    {
        return match ($this->active) {
            'matrix' => route('timetable.index', array_filter([
                'timetable_id' => $target->id,
                'time_slot_mode' => request()->query('time_slot_mode') === 'expanded' ? 'expanded' : null,
            ])),
            'lanes' => route('timetables.lanes.index', $target),
            'tasks' => route('timetables.tasks.index', $target),
            'assignments' => route('timetables.assignments', array_filter([
                'timetable' => $target,
                'tab' => is_string(request()->query('tab')) ? request()->query('tab') : null,
            ])),
            'goza-checkin' => route('timetables.goza.checkin.index', $target),
            'goza-setup-patrol' => route('timetables.goza.setup-patrol.index', $target),
            'goza-incidents' => route('timetables.goza.incidents.index', $target),
            default => route('timetables.show', $target),
        };
    }

    /**
     * 現在表示中の画面が属する業務グループを解決
     */
    public function activeGroup(): string
    {
        return match (true) {
            in_array($this->active, ['matrix', 'show'], true) => 'matrix',
            in_array($this->active, ['lanes', 'tasks'], true) => 'tasks',
            $this->active === 'assignments' => 'assignments',
            in_array($this->active, ['goza-checkin', 'goza-setup-patrol', 'goza-incidents'], true) => 'goza',
            default => 'matrix',
        };
    }

    /**
     * グループ内のフラットな水平サブタブ一覧を取得
     *
     * @return array<int, array{key: string, label: string, icon: string, url: string}>
     */
    public function subTabs(): array
    {
        if (! $this->timetable) {
            return [];
        }

        return match ($this->activeGroup()) {
            'matrix' => [
                ['key' => 'matrix', 'label' => '当日進行表', 'icon' => '⏱️', 'url' => route('timetable.index', ['timetable_id' => $this->timetable->id])],
                ['key' => 'show', 'label' => '運行概要・帳票ハブ', 'icon' => '🎛️', 'url' => route('timetables.show', $this->timetable)],
            ],
            'tasks' => [
                ['key' => 'lanes', 'label' => '担当班編成', 'icon' => '🏷️', 'url' => route('timetables.lanes.index', $this->timetable)],
                ['key' => 'tasks', 'label' => 'タスク管理', 'icon' => '📋', 'url' => route('timetables.tasks.index', $this->timetable)],
            ],
            'assignments' => [
                ['key' => 'assignments', 'label' => '班別配置・応援派遣', 'icon' => '🧑‍🤝‍🧑', 'url' => route('timetables.assignments', $this->timetable)],
            ],
            'goza' => [
                ['key' => 'goza-checkin', 'label' => '当日受付・集金', 'icon' => '🧾', 'url' => route('timetables.goza.checkin.index', $this->timetable)],
                ['key' => 'goza-setup-patrol', 'label' => '設営確認巡回', 'icon' => '🦺', 'url' => route('timetables.goza.setup-patrol.index', $this->timetable)],
                ['key' => 'goza-incidents', 'label' => 'インシデント記録', 'icon' => '🚨', 'url' => route('timetables.goza.incidents.index', $this->timetable)],
            ],
            default => [],
        };
    }

    public function render(): View
    {
        return view('components.timetable-context-bar');
    }
}
