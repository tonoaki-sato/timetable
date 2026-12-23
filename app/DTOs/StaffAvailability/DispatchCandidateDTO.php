<?php

namespace App\DTOs\StaffAvailability;

use App\Enums\StaffAvailabilityStatus;
use App\Models\Staff;

readonly class DispatchCandidateDTO
{
    public function __construct(
        public Staff $staff,
        public int $sourceSectionId,
        public string $sourceSectionName,
        public string $sourceSectionIcon,
        public bool $isHeadquarters,
        public StaffAvailabilityStatus $availabilityStatus,
        public ?string $freeUntilHi,
        public ?int $minutesUntilNextTask,
        public ?string $nextTaskLabel,
        public string $assignmentPhaseLabel,
    ) {}
}
