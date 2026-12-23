<?php

namespace App\DTOs\StaffAvailability;

use App\Enums\StaffAvailabilityStatus;
use App\Models\Staff;

readonly class DispatchCandidateDTO
{
    public function __construct(
        public Staff $staff,
        public int $sourceLaneId,
        public string $sourceLaneName,
        public string $sourceLaneIcon,
        public bool $isHeadquarters,
        public StaffAvailabilityStatus $availabilityStatus,
        public ?string $freeUntilHi,
        public ?int $minutesUntilNextTask,
        public ?string $nextTaskLabel,
        public string $assignmentPhaseLabel,
    ) {}
}
