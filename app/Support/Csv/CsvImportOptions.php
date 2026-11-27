<?php

namespace App\Support\Csv;

readonly class CsvImportOptions
{
    public function __construct(
        public int $maxRows = 2000,
        public int $maxColumns = 50,
        public int $maxCellLength = 4000,
        public int $maxFileSizeKb = 5120,
        public bool $rejectFormulaInTextCells = true,
        public bool $rejectHtmlTags = true,
    ) {}
}
