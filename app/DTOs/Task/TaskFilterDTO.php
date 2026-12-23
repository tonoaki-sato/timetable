<?php

namespace App\DTOs\Task;

use Carbon\Carbon;

readonly class TaskFilterDTO
{
    /**
     * @param  list<string>|null  $selectedSectionTokens  null=全選択, []=全解除, ['1','2','unassigned']=指定班のみ
     */
    public function __construct(
        public ?Carbon $dateFrom = null,
        public ?Carbon $dateTo = null,
        public ?int $taskGroupId = null,
        public ?array $selectedSectionTokens = null,
        public ?string $keyword = null,
    ) {}

    public function hasDateRange(): bool
    {
        return $this->dateFrom !== null || $this->dateTo !== null;
    }

    public function isAllSectionsSelected(): bool
    {
        return $this->selectedSectionTokens === null;
    }

    public function isNoSectionsSelected(): bool
    {
        return $this->selectedSectionTokens === [];
    }

    public function isSectionTokenSelected(string $token): bool
    {
        return $this->selectedSectionTokens === null || in_array($token, $this->selectedSectionTokens, true);
    }

    public function includesUnassignedSection(): bool
    {
        return $this->isSectionTokenSelected('unassigned');
    }

    /**
     * @return list<int>
     */
    public function selectedSectionIds(): array
    {
        if ($this->selectedSectionTokens === null) {
            return [];
        }

        $ids = [];
        foreach ($this->selectedSectionTokens as $token) {
            if (ctype_digit($token) && (int) $token > 0) {
                $ids[] = (int) $token;
            }
        }

        return $ids;
    }

    public function sectionsQueryValue(): string
    {
        if ($this->selectedSectionTokens === null) {
            return '';
        }

        if ($this->selectedSectionTokens === []) {
            return 'none';
        }

        return implode(',', $this->selectedSectionTokens);
    }

    public function hasActiveFilters(): bool
    {
        return $this->hasDateRange()
            || $this->taskGroupId !== null
            || $this->selectedSectionTokens !== null
            || ($this->keyword !== null && trim($this->keyword) !== '');
    }
}
