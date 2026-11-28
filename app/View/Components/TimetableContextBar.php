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
            in_array($this->active, ['matrix', 'lane-timeline', 'timeline', 'logistics-timeline'], true) => 'operations',
            in_array($this->active, ['lanes', 'tasks', 'assignments', 'logistics'], true) => 'planning',
            in_array($this->active, ['layouts', 'layouts-booths', 'site-maps', 'cone-maps'], true) => 'layouts',
            in_array($this->active, ['goza-extinguishers', 'goza-checkin', 'goza-setup-patrol', 'goza-incidents'], true) => 'goza',
            default => 'show',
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
            'operations' => [
                ['key' => 'matrix', 'label' => '当日進行表', 'icon' => '⏱️', 'url' => route('timetable.index', ['timetable_id' => $this->timetable->id])],
                ['key' => 'lane-timeline', 'label' => '班別タイムライン', 'icon' => '📊', 'url' => route('timetables.lane-timeline', $this->timetable)],
                ['key' => 'timeline', 'label' => 'スタッフタイムライン', 'icon' => '👥', 'url' => route('timetables.staff-timeline', $this->timetable)],
                ['key' => 'logistics-timeline', 'label' => '搬出入タイムライン', 'icon' => '🚚', 'url' => route('timetables.logistics-timeline', $this->timetable)],
            ],
            'planning' => [
                ['key' => 'lanes', 'label' => '担当班編成', 'icon' => '🏷️', 'url' => route('timetables.lanes.index', $this->timetable)],
                ['key' => 'tasks', 'label' => 'タスク計画', 'icon' => '📋', 'url' => route('timetables.tasks.index', $this->timetable)],
                ['key' => 'assignments', 'label' => '人員事前配置', 'icon' => '👥', 'url' => route('timetables.assignments', $this->timetable)],
                ['key' => 'logistics', 'label' => '搬出入計画', 'icon' => '🚚', 'url' => route('timetables.logistics.index', $this->timetable)],
            ],
            'layouts' => [
                ['key' => 'layouts', 'label' => '配置計画サマリー', 'icon' => '🗺️', 'url' => route('timetables.layouts.index', $this->timetable)],
                ['key' => 'layouts-booths', 'label' => '配置一覧（ブース・設備）', 'icon' => '📋', 'url' => route('timetables.layouts.booths', $this->timetable)],
                ['key' => 'site-maps', 'label' => '白地図エディタ', 'icon' => '🎨', 'url' => route('timetables.site-maps.editor', $this->timetable)],
                ['key' => 'cone-maps', 'label' => 'カラーコーン配置エディタ', 'icon' => '🔺', 'url' => route('timetables.cone-maps.editor', $this->timetable)],
            ],
            'goza' => [
                ['key' => 'goza-extinguishers', 'label' => '区画配置＆消火器算定', 'icon' => '🧯', 'url' => route('timetables.goza.extinguishers.index', $this->timetable)],
                ['key' => 'goza-checkin', 'label' => '本陣受付・集金・貸出返却', 'icon' => '🧾', 'url' => route('timetables.goza.checkin.index', $this->timetable)],
                ['key' => 'goza-setup-patrol', 'label' => '設営巡回＆消火器持参配布', 'icon' => '🦺', 'url' => route('timetables.goza.setup-patrol.index', $this->timetable)],
                ['key' => 'goza-incidents', 'label' => '現場インシデント記録', 'icon' => '🚨', 'url' => route('timetables.goza.incidents.index', $this->timetable)],
            ],
            default => [],
        };
    }

    public function render(): View
    {
        return view('components.timetable-context-bar');
    }
}
