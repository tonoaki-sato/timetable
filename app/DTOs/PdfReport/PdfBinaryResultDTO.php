<?php

namespace App\DTOs\PdfReport;

readonly class PdfBinaryResultDTO
{
    /**
     * @param  array<string, mixed>  $generationOptions
     */
    public function __construct(
        public string $binary,
        public string $filename,
        public string $reportTitle,
        public bool $containsSensitive,
        public ?string $targetLabel = null,
        public array $generationOptions = [],
    ) {}
}
