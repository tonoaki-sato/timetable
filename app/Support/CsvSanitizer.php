<?php

namespace App\Support;

use App\Support\Csv\CsvCellSanitizer;
use App\Support\Csv\CsvImportOptions;
use App\Support\Csv\CsvImportReader;
use Illuminate\Http\UploadedFile;

class CsvSanitizer
{
    /**
     * CSV数式インジェクション対策用サニタイズ（エクスポート時）
     */
    public static function sanitizeForExport(?string $value): string
    {
        return CsvCellSanitizer::sanitizeForExport($value);
    }

    /**
     * アップロードCSVファイルを検証・UTF-8変換・安全パースして行配列へ変換
     *
     * @return array<int, array<int, string>>
     */
    public static function parseUploadedCsv(UploadedFile $file, ?CsvImportOptions $options = null): array
    {
        return CsvImportReader::read($file, $options);
    }
}
