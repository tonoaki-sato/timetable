<?php

namespace App\Support;

use App\Support\Csv\CsvCellSanitizer;

class CsvSanitizer
{
    /**
     * CSV数式インジェクション対策用サニタイズ（エクスポート時）
     */
    public static function sanitizeForExport(?string $value): string
    {
        return CsvCellSanitizer::sanitizeForExport($value);
    }
}
