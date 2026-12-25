<?php

namespace App\Services\Goza\Csv;

use App\Support\Csv\CsvCellSanitizer;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class GozaWebCsvParser
{
    /**
     * 外部Web申込フォーム28項目CSVの必須ヘッダー定義
     *
     * @var array<int, string>
     */
    public const array EXPECTED_HEADERS = [
        'ID',
        '申込日時',
        '種別',
        '区分',
        '出店責任者',
        '屋号',
        '住所',
        '電話',
        'メール',
        '代理者',
        '出店予定人数',
        '参加者名簿提出済み',
        '参加者氏名',
        '紹介者',
        '店舗種類',
        '品目',
        '詳細説明',
        '加熱機器',
        '区画数',
        'タープテント',
        'ウエイト',
        '机',
        '椅子',
        '出店料小計',
        'レンタル小計',
        '合計金額',
        'ご相談メモ',
        '確認済み',
    ];

    /**
     * @param  array<int, string>  $headerRow
     * @return array<string, int>
     *
     * @throws ValidationException
     */
    public function resolveHeaderMap(array $headerRow): array
    {
        $flipped = [];
        foreach ($headerRow as $idx => $name) {
            if ($name !== '' && ! isset($flipped[$name])) {
                $flipped[$name] = $idx;
            }
        }

        $missing = [];
        foreach (self::EXPECTED_HEADERS as $expected) {
            if (! array_key_exists($expected, $flipped)) {
                $missing[] = $expected;
            }
        }

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'csv_file' => ['外部Web申込28項目CSVの必須列が不足しています: '.implode(', ', $missing)],
            ]);
        }

        return $flipped;
    }

    /**
     * CSVデータ1行をサニタイズして連想配列で返却する
     *
     * @param  array<int, string>  $rawRow
     * @param  array<string, int>  $columnIndexMap
     * @return array<string, string|null>
     *
     * @throws ValidationException
     */
    public function sanitizeRow(array $rawRow, array $columnIndexMap, int $rowNumber): array
    {
        $get = static fn (string $col): string => (string) ($rawRow[$columnIndexMap[$col]] ?? '');

        return [
            'external_csv_id' => CsvCellSanitizer::sanitizeTextForImport($get('ID'), 'ID', $rowNumber),
            'applied_at_raw' => CsvCellSanitizer::sanitizeTextForImport($get('申込日時'), '申込日時', $rowNumber),
            'source_raw' => CsvCellSanitizer::sanitizeTextForImport($get('種別'), '種別', $rowNumber),
            'member_raw' => CsvCellSanitizer::sanitizeTextForImport($get('区分'), '区分', $rowNumber),
            'contact_person' => CsvCellSanitizer::sanitizeTextForImport($get('出店責任者'), '出店責任者', $rowNumber),
            'vendor_name' => CsvCellSanitizer::sanitizeTextForImport($get('屋号'), '屋号', $rowNumber),
            'address' => CsvCellSanitizer::sanitizeTextForImport($get('住所'), '住所', $rowNumber),
            'phone' => CsvCellSanitizer::sanitizePhoneForImport($get('電話'), '電話', $rowNumber),
            'email' => CsvCellSanitizer::sanitizeTextForImport($get('メール'), 'メール', $rowNumber),
            'proxy_name' => CsvCellSanitizer::sanitizeTextForImport($get('代理者'), '代理者', $rowNumber),
            'staff_count_raw' => CsvCellSanitizer::sanitizeNumericForImport($get('出店予定人数'), '出店予定人数', $rowNumber),
            'roster_submitted_raw' => CsvCellSanitizer::sanitizeTextForImport($get('参加者名簿提出済み'), '参加者名簿提出済み', $rowNumber),
            'participant_names' => CsvCellSanitizer::sanitizeTextForImport($get('参加者氏名'), '参加者氏名', $rowNumber),
            'recommender_name' => CsvCellSanitizer::sanitizeTextForImport($get('紹介者'), '紹介者', $rowNumber),
            'category_raw' => CsvCellSanitizer::sanitizeTextForImport($get('店舗種類'), '店舗種類', $rowNumber),
            'items_summary' => CsvCellSanitizer::sanitizeTextForImport($get('品目'), '品目', $rowNumber),
            'item_details' => CsvCellSanitizer::sanitizeTextForImport($get('詳細説明'), '詳細説明', $rowNumber),
            'heating_raw' => CsvCellSanitizer::sanitizeTextForImport($get('加熱機器'), '加熱機器', $rowNumber),
            'booth_units_raw' => CsvCellSanitizer::sanitizeNumericForImport($get('区画数'), '区画数', $rowNumber, allowDecimal: true),
            'tarp_qty_raw' => CsvCellSanitizer::sanitizeNumericForImport($get('タープテント'), 'タープテント', $rowNumber),
            'weight_qty_raw' => CsvCellSanitizer::sanitizeNumericForImport($get('ウエイト'), 'ウエイト', $rowNumber),
            'table_qty_raw' => CsvCellSanitizer::sanitizeNumericForImport($get('机'), '机', $rowNumber),
            'chair_qty_raw' => CsvCellSanitizer::sanitizeNumericForImport($get('椅子'), '椅子', $rowNumber),
            'csv_booth_fee_raw' => CsvCellSanitizer::sanitizeNumericForImport($get('出店料小計'), '出店料小計', $rowNumber),
            'csv_rental_fee_raw' => CsvCellSanitizer::sanitizeNumericForImport($get('レンタル小計'), 'レンタル小計', $rowNumber),
            'csv_total_fee_raw' => CsvCellSanitizer::sanitizeNumericForImport($get('合計金額'), '合計金額', $rowNumber),
            'memo' => CsvCellSanitizer::sanitizeTextForImport($get('ご相談メモ'), 'ご相談メモ', $rowNumber),
            'confirmed_raw' => CsvCellSanitizer::sanitizeTextForImport($get('確認済み'), '確認済み', $rowNumber),
        ];
    }

    public function parseBool(string $raw): bool
    {
        $v = mb_strtolower(trim($raw), 'UTF-8');

        return in_array($v, ['1', 'true', 'yes', 'はい', '済', '提出済み', '確認済み', '○'], true);
    }

    public function parseAppliedAt(string $raw): ?Carbon
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        try {
            return Carbon::parse($trimmed);
        } catch (\Throwable) {
            return null;
        }
    }
}
