<?php

namespace App\DTOs\Staff;

use Carbon\CarbonImmutable;

readonly class TokenRotationResultDTO
{
    /**
     * @param  list<int>  $rotatedStaffIds
     */
    public function __construct(
        public int $targetedCount,
        public int $rotatedCount,
        public int $skippedCount,
        public bool $dryRun,
        public bool $silentReissue,
        public array $rotatedStaffIds,
        public int $existingStaffCardsSnapshotCount,
        public CarbonImmutable $executedAt,
    ) {}
}
