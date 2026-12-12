<?php

namespace App\View\Components;

use App\Models\Timetable;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class TimetableContextBar extends Component
{
    public function __construct(
        public ?Timetable $timetable = null,
        public string $active = 'matrix',
    ) {}

    /**
     * 現在表示中の画面が属する業務グループを解決
     */
    public function activeGroup(): string
    {
        return match (true) {
            in_array($this->active, ['matrix', 'show'], true) => 'matrix',
            in_array($this->active, ['lanes', 'tasks'], true) => 'tasks',
            $this->active === 'assignments' => 'assignments',
            $this->active === 'booth-facility-masters' => 'booth-facility-masters',
            in_array($this->active, ['site-maps', 'cone-maps'], true) => 'maps',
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
            'booth-facility-masters' => [
                ['key' => 'booth-facility-masters', 'label' => 'ブース・設備マスター', 'icon' => '🗂️', 'url' => route('timetables.booth-facility-masters.index', $this->timetable)],
            ],
            'maps' => [
                ['key' => 'site-maps', 'label' => '会場図面エディタ', 'icon' => '🎨', 'url' => route('timetables.site-maps.editor', $this->timetable)],
                ['key' => 'cone-maps', 'label' => 'カラーコーン配置', 'icon' => '🔺', 'url' => route('timetables.cone-maps.editor', $this->timetable)],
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
