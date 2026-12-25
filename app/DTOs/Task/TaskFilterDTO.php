<?php

namespace App\DTOs\Task;

use Carbon\Carbon;
use Illuminate\Http\Request;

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

    /**
     * HTTPリクエストのクエリパラメータから TaskFilterDTO を構築
     */
    public static function fromRequest(Request $request): self
    {
        if ($request->filled('date')) {
            $parsed = self::safeParseDate((string) $request->query('date'));
            $dateFrom = $parsed;
            $dateTo = $parsed?->copy();
        } elseif ($request->has('date_from') || $request->has('date_to')) {
            $dateFrom = $request->filled('date_from') ? self::safeParseDate((string) $request->query('date_from')) : null;
            $dateTo = $request->filled('date_to') ? self::safeParseDate((string) $request->query('date_to')) : null;
        } else {
            $dateFrom = Carbon::today();
            $dateTo = null;
        }

        $sectionToken = self::parseSectionToken($request);
        $keyword = $request->filled('search') ? (string) $request->query('search') : null;

        return new self(
            dateFrom: $dateFrom,
            dateTo: $dateTo,
            sectionToken: $sectionToken,
            keyword: $keyword,
        );
    }

    private static function parseSectionToken(Request $request): ?string
    {
        if (! $request->filled('section')) {
            return null;
        }

        $token = trim((string) $request->query('section'));
        if ($token === 'unassigned') {
            return 'unassigned';
        }

        if (ctype_digit($token) && (int) $token > 0) {
            return (string) (int) $token;
        }

        return null;
    }

    private static function safeParseDate(string $value): ?Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m-d', substr($value, 0, 10))?->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
