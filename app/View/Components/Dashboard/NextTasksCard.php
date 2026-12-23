<?php

namespace App\View\Components\Dashboard;

use App\DTOs\NextTasksContext;
use App\Models\EditionSection;
use App\Models\Task;
use App\Services\NextTasksService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class NextTasksCard extends Component
{
    public readonly NextTasksContext $context;

    public readonly Carbon $now;

    public readonly int $limit;

    public function __construct(
        protected NextTasksService $nextTasksService,
        int $limit = NextTasksService::DEFAULT_LIMIT,
        ?Carbon $now = null,
        ?NextTasksContext $nextTasksContext = null
    ) {
        $this->limit = $limit;
        $this->now = $now ?? Carbon::now('Asia/Tokyo');
        $this->context = $nextTasksContext ?? $this->nextTasksService->getCurrentContext($this->now, $this->limit);
    }

    public function isMainEventDay(): bool
    {
        return $this->context->isMainEventDay;
    }

    public function hasTasks(): bool
    {
        return $this->context->tasks->isNotEmpty();
    }

    public function hasMoreTasks(): bool
    {
        return $this->context->totalNextCount > $this->context->tasks->count();
    }

    public function formatTimeRange(Task $task): string
    {
        return $task->presenter()->timeRange();
    }

    public function formatTaskRemainingTime(Task $task): string
    {
        return $task->start_at
            ? $this->nextTasksService->formatRemainingTime($this->now, $task->start_at)
            : '';
    }

    public function formatSectionDisplay(Task $task): string
    {
        $group = $task->taskGroup;
        $section = $group?->section;
        /** @var EditionSection|null $el */
        $el = $task->getAttribute('context_edition_section');

        if ($section === null) {
            $gIcon = $group?->presenter()->iconLabel() ?? '📂';
            $gName = $group?->name ?? '未分類';

            return "{$gIcon} {$gName}（班未割当）";
        }

        $icon = $section->icon ? "{$section->icon} " : '';
        $name = $section->name;
        $leadName = $el?->leadStaff?->name;

        if ($leadName !== null && $leadName !== '') {
            return "{$icon}{$name} ({$leadName})";
        }

        return "{$icon}{$name}";
    }

    public function render(): View
    {
        return view('components.dashboard.next-tasks-card');
    }
}
