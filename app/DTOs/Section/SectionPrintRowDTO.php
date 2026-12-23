<?php

namespace App\DTOs\Section;

use App\Enums\SectionType;

/**
 * 担当班一覧PDFの1行分の表示データを保持するDTO
 */
readonly class SectionPrintRowDTO
{
    /**
     * @param  array<int, string>  $assignedStaffNames
     */
    public function __construct(
        public int $orderNumber,
        public string $name,
        public string $colorKey,
        public string $leadName,
        public string $leadAffiliation,
        public bool $hasLead,
        public string $description,
        public array $assignedStaffNames = [],
        public string $orderLabel = '',
        public bool $isChild = false,
        public SectionType $sectionType = SectionType::FullDay,
        public string $leadRoleLabel = '班長',
    ) {}
}
