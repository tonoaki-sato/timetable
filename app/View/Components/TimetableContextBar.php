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
                'show_all_sections' => request()->boolean('show_all_sections') ? '1' : null,
            ])),
            default => route('timetables.show', $target),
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

        return [
            ['key' => 'matrix', 'label' => '当日進行表', 'icon' => '⏱️', 'url' => route('timetable.index', ['timetable_id' => $this->timetable->id])],
            ['key' => 'show', 'label' => '運行概要・帳票ハブ', 'icon' => '🎛️', 'url' => route('timetables.show', $this->timetable)],
        ];
    }

    public function render(): View
    {
        return view('components.timetable-context-bar');
    }
}
