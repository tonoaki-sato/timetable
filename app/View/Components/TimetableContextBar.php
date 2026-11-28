<?php

namespace App\View\Components;

use App\Models\Timetable;
use App\Services\GozaPlacementValidationService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class TimetableContextBar extends Component
{
    /** @var array{total: int, avoid_count: int, screen_warning_count: int, prefer_unmet_count: int}|null */
    protected ?array $placementAlertCache = null;

    protected bool $placementAlertLoaded = false;

    public function __construct(
        public ?Timetable $timetable = null,
        public string $active = 'matrix',
        protected ?GozaPlacementValidationService $placementValidationService = null,
    ) {
        $this->placementValidationService ??= app(GozaPlacementValidationService::class);
    }

    /**
     * 現在表示中の画面が属する業務グループを解決
     */
    public function activeGroup(): string
    {
        return match (true) {
            in_array($this->active, ['matrix', 'show'], true) => 'matrix',
            in_array($this->active, ['lane-timeline', 'tasks', 'lanes'], true) => 'tasks',
            in_array($this->active, ['assignments', 'timeline'], true) => 'assignments',
            in_array($this->active, ['logistics', 'logistics-timeline'], true) => 'logistics',
            in_array($this->active, ['layouts', 'layouts-booths', 'goza-extinguishers'], true) => 'layouts',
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
                ['key' => 'lane-timeline', 'label' => '班別タイムライン', 'icon' => '📊', 'url' => route('timetables.lane-timeline', $this->timetable)],
                ['key' => 'tasks', 'label' => 'タスク一覧', 'icon' => '📋', 'url' => route('timetables.tasks.index', $this->timetable)],
                ['key' => 'lanes', 'label' => '担当班編成', 'icon' => '🏷️', 'url' => route('timetables.lanes.index', $this->timetable)],
            ],
            'assignments' => [
                ['key' => 'assignments', 'label' => 'タスク別配置', 'icon' => '🧩', 'url' => route('timetables.assignments', $this->timetable)],
                ['key' => 'timeline', 'label' => 'スタッフタイムライン', 'icon' => '👥', 'url' => route('timetables.staff-timeline', $this->timetable)],
            ],
            'logistics' => [
                ['key' => 'logistics', 'label' => '搬出入ステップ一覧', 'icon' => '📋', 'url' => route('timetables.logistics.index', $this->timetable)],
                ['key' => 'logistics-timeline', 'label' => '搬出入タイムライン', 'icon' => '📊', 'url' => route('timetables.logistics-timeline', $this->timetable)],
            ],
            'layouts' => [
                ['key' => 'layouts', 'label' => '配置一覧・集計', 'icon' => '📋', 'url' => route('timetables.layouts.index', $this->timetable)],
                ['key' => 'goza-extinguishers', 'label' => '消火器算定・制約', 'icon' => '🧯', 'url' => route('timetables.goza.extinguishers.index', $this->timetable)],
            ],
            'maps' => [
                ['key' => 'site-maps', 'label' => '白地図エディタ', 'icon' => '🎨', 'url' => route('timetables.site-maps.editor', $this->timetable)],
                ['key' => 'cone-maps', 'label' => 'カラーコーン配置', 'icon' => '🔺', 'url' => route('timetables.cone-maps.editor', $this->timetable)],
            ],
            'goza' => [
                ['key' => 'goza-checkin', 'label' => '当日受付・集金', 'icon' => '🧾', 'url' => route('timetables.goza.checkin.index', $this->timetable)],
                ['key' => 'goza-setup-patrol', 'label' => '設営巡回・消火器', 'icon' => '🦺', 'url' => route('timetables.goza.setup-patrol.index', $this->timetable)],
                ['key' => 'goza-incidents', 'label' => 'インシデント記録', 'icon' => '🚨', 'url' => route('timetables.goza.incidents.index', $this->timetable)],
            ],
            default => [],
        };
    }

    /**
     * 会場・図面・安全チェックグループ表示時のみ配置制約アラートサマリーを取得
     *
     * @return array{total: int, avoid_count: int, screen_warning_count: int, prefer_unmet_count: int}|null
     */
    public function placementAlertSummary(): ?array
    {
        if (! $this->timetable || ! in_array($this->activeGroup(), ['layouts', 'maps'], true)) {
            return null;
        }

        if (! $this->placementAlertLoaded) {
            $this->placementAlertCache = $this->placementValidationService->getAlertBadgeSummary($this->timetable);
            $this->placementAlertLoaded = true;
        }

        return $this->placementAlertCache;
    }

    public function render(): View
    {
        return view('components.timetable-context-bar');
    }
}
