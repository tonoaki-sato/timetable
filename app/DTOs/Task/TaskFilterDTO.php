<?php

namespace App\DTOs\Task;

use Carbon\Carbon;

readonly class TaskFilterDTO
{
    /**
     * @param  string|null  $sectionToken  null=すべての担当班, 'unassigned'=担当班未設定, '123'=指定担当班ID
     */
    public function __construct(
        public ?Carbon $dateFrom = null,
        public ?Carbon $dateTo = null,
        public ?string $sectionToken = null,
        public ?string $keyword = null,
    ) {}

    public function hasDateRange(): bool
    {
        return $this->dateFrom !== null || $this->dateTo !== null;
    }

    public function isDefaultDatePreset(): bool
    {
        return $this->dateFrom !== null
            && $this->dateFrom->isSameDay(Carbon::today())
            && $this->dateTo === null;
    }

    public function hasSectionFilter(): bool
    {
        return $this->sectionToken !== null;
    }

    public function isUnassignedSectionSelected(): bool
    {
        return $this->sectionToken === 'unassigned';
    }

    public function selectedSectionId(): ?int
    {
        if ($this->sectionToken !== null && ctype_digit($this->sectionToken) && (int) $this->sectionToken > 0) {
            return (int) $this->sectionToken;
        }

        return null;
    }

    public function matchesSectionToken(string $token): bool
    {
        return $this->sectionToken === null || $this->sectionToken === $token;
    }

    public function hasActiveFilters(): bool
    {
        return ! $this->isDefaultDatePreset()
            || $this->hasSectionFilter()
            || ($this->keyword !== null && trim($this->keyword) !== '');
    }
}
