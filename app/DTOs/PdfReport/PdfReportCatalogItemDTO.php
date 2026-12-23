<?php

namespace App\DTOs\PdfReport;

use App\Enums\PdfReportKey;
use App\Enums\PdfReportScope;
use App\Models\EditionPdfSnapshot;

readonly class PdfReportCatalogItemDTO
{
    /**
     * @param  array<int, self>  $children
     */
    public function __construct(
        public PdfReportKey $key,
        public ?string $targetType,
        public ?int $targetId,
        public string $title,
        public ?string $subtitle,
        public string $paperLabel,
        public string $purpose,
        public string $specSummary,
        public PdfReportScope $scope,
        public string $downloadUrl,
        public ?string $previewUrl,
        public ?int $recordCount,
        public string $countLabel,
        public bool $isAvailable,
        public ?string $unavailableReason,
        public ?string $manageUrl,
        public ?EditionPdfSnapshot $latestSnapshot,
        public int $snapshotCount,
        public bool $supportsSensitive,
        public bool $isChild = false,
        public array $children = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toDetailPayload(): array
    {
        return [
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'category_label' => $this->key->category()->label(),
            'category_icon' => $this->key->category()->icon(),
            'paper_label' => $this->paperLabel,
            'scope_label' => $this->scope->label(),
            'purpose' => $this->purpose,
            'spec_summary' => $this->specSummary,
            'count_label' => $this->countLabel,
            'supports_sensitive' => $this->supportsSensitive,
            'latest_version' => $this->latestSnapshot?->version_label,
            'latest_created_at' => $this->latestSnapshot?->presenter()->createdAtLabel(),
            'latest_size' => $this->latestSnapshot?->presenter()->formattedFileSize(),
            'latest_sensitive' => $this->latestSnapshot?->contains_sensitive ?? false,
            'snapshot_count' => $this->snapshotCount,
            'manage_url' => $this->manageUrl,
        ];
    }

    public function selectableKey(): string
    {
        return $this->key->value.'|'.($this->targetId ?? '');
    }
}
