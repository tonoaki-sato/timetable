<?php

namespace App\View\Components\Dashboard;

use App\DTOs\NowTasksContext;
use App\Models\Task;
use App\Models\TimetableLane;
use App\Services\NowTasksService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;

class NowTasksCard extends Component
{
    public readonly NowTasksContext $context;

    public readonly Carbon $now;

    public function __construct(
        protected NowTasksService $nowTasksService,
        ?Carbon $now = null,
        ?NowTasksContext $nowTasksContext = null
    ) {
        $this->now = $now ?? Carbon::now('Asia/Tokyo');
        $this->context = $nowTasksContext ?? $this->nowTasksService->getCurrentContext($this->now);
    }

    public function isMainEventDay(): bool
    {
        return $this->context->isMainEventDay;
    }

    public function hasTasks(): bool
    {
        return $this->context->tasks->isNotEmpty();
    }

    public function taskCount(): int
    {
        return $this->context->tasks->count();
    }

    public function formatTimeRange(Task $task): string
    {
        return $task->presenter()->timeRange();
    }

    public function formatLaneDisplay(Task $task): string
    {
        $group = $task->taskGroup;
        $lane = $group?->lane;
        /** @var TimetableLane|null $tl */
        $tl = $task->getAttribute('context_timetable_lane');

        if ($lane === null) {
            $gIcon = $group?->presenter()->iconLabel() ?? '📂';
            $gName = $group?->name ?? '未分類';

            return "{$gIcon} {$gName}（班未割当）";
        }

        $icon = $lane->icon ? "{$lane->icon} " : '';
        $name = $lane->name;
        $leadName = $tl?->leadStaff?->name;

        if ($leadName !== null && $leadName !== '') {
            return "{$icon}{$name} ({$leadName})";
        }

        return "{$icon}{$name}";
    }

    public function formatContentSummary(Task $task): ?string
    {
        $raw = $task->content;
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $normalized = preg_replace('/\s+/u', ' ', trim($raw)) ?? '';

        return Str::limit($normalized, 45);
    }

    public function render(): View
    {
        return view('components.dashboard.now-tasks-card');
    }
}
