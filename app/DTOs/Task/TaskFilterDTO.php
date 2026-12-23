<?php

namespace App\DTOs\Task;

use Carbon\Carbon;

readonly class TaskFilterDTO
{
    /**
     * @param  list<string>|null  $selectedLaneTokens  null=全選択, []=全解除, ['1','2','unassigned']=指定班のみ
     */
    public function __construct(
        public ?Carbon $dateFrom = null,
        public ?Carbon $dateTo = null,
        public ?int $taskGroupId = null,
        public ?array $selectedLaneTokens = null,
        public ?string $keyword = null,
    ) {}

    public function hasDateRange(): bool
    {
        return $this->dateFrom !== null || $this->dateTo !== null;
    }

    public function isAllLanesSelected(): bool
    {
        return $this->selectedLaneTokens === null;
    }

    public function isNoLanesSelected(): bool
    {
        return $this->selectedLaneTokens === [];
    }

    public function isLaneTokenSelected(string $token): bool
    {
        return $this->selectedLaneTokens === null || in_array($token, $this->selectedLaneTokens, true);
    }

    public function includesUnassignedLane(): bool
    {
        return $this->isLaneTokenSelected('unassigned');
    }

    /**
     * @return list<int>
     */
    public function selectedLaneIds(): array
    {
        if ($this->selectedLaneTokens === null) {
            return [];
        }

        $ids = [];
        foreach ($this->selectedLaneTokens as $token) {
            if (ctype_digit($token) && (int) $token > 0) {
                $ids[] = (int) $token;
            }
        }

        return $ids;
    }

    public function lanesQueryValue(): string
    {
        if ($this->selectedLaneTokens === null) {
            return '';
        }

        if ($this->selectedLaneTokens === []) {
            return 'none';
        }

        return implode(',', $this->selectedLaneTokens);
    }

    public function hasActiveFilters(): bool
    {
        return $this->hasDateRange()
            || $this->taskGroupId !== null
            || $this->selectedLaneTokens !== null
            || ($this->keyword !== null && trim($this->keyword) !== '');
    }
}
