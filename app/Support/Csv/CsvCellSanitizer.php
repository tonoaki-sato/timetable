<?php

namespace App\Support\Csv;

use Illuminate\Validation\ValidationException;

class CsvCellSanitizer
{
    /**
     * CSV数式インジェクション対策用サニタイズ（エクスポート時）
     *
     * 先頭の `=`, `+`, `-`, `@`, `\t`, `\r`, `\n`、および先頭空白・制御文字の直後に
     * `=`, `+`, `-`, `@` が続く場合に先頭へ `'` を付与する。
     */
    public static function sanitizeForExport(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)) {
            return "'".$value;
        }

        if (preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * 制御文字・Unicode BiDi制御文字を除去し、改行コードを `\n` に正規化
     */
    public static function normalizeText(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", $value);
        // 危険なASCII制御文字（\t と \n は除く）を除去
        $normalized = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $normalized);
        // Unicode双方向制御文字（BiDi: TroJan Source / 表示偽装対策）を除去
        $normalized = (string) preg_replace('/[\x{202A}-\x{202E}\x{2066}-\x{2069}\x{200E}\x{200F}\x{061C}]/u', '', $normalized);

        return $normalized;
    }

    /**
     * スプレッドシート数式起動パターン（=,+,-,@,\t,\r,\n 等）を含むか判定
     */
    public static function hasFormulaPrefix(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        return preg_match('/^[\t\r\n]|^[\s\x00-\x1F]*[=+\-@]/u', $value) === 1;
    }

    /**
     * HTMLタグ混入を含むか判定
     */
    public static function hasHtmlTag(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        return preg_match('/<[a-zA-Z\/!][^>]*>/u', $value) === 1;
    }

    /**
     * 一般テキストセルの取込用検証・無害化
     *
     * @throws ValidationException
     */
    public static function sanitizeTextForImport(
        ?string $value,
        string $fieldLabel,
        int $rowNumber,
        bool $rejectFormula = true,
        bool $rejectHtml = true,
        string $errorKey = 'csv_file',
    ): string {
        $rawNormalized = self::normalizeText($value);

        // 先頭にタブや改行が付いたままの攻撃パターンをtrim前に検知
        if ($rejectFormula && self::hasFormulaPrefix($rawNormalized)) {
            throw ValidationException::withMessages([
                $errorKey => ["{$rowNumber}行目の「{$fieldLabel}」に数式インジェクションとみなされる危険な先頭記号が含まれています。"],
            ]);
        }

        $trimmed = trim($rawNormalized);

        if ($rejectFormula && self::hasFormulaPrefix($trimmed)) {
            throw ValidationException::withMessages([
                $errorKey => ["{$rowNumber}行目の「{$fieldLabel}」に数式インジェクションとみなされる危険な先頭記号が含まれています。"],
            ]);
        }

        if ($rejectHtml && self::hasHtmlTag($trimmed)) {
            throw ValidationException::withMessages([
                $errorKey => ["{$rowNumber}行目の「{$fieldLabel}」にHTMLタグが含まれています。プレーンテキストのみ指定してください。"],
            ]);
        }

        return $trimmed;
    }

    /**
     * 電話番号セルの取込用正規化・ホワイトリスト検証
     *
     * @throws ValidationException
     */
    public static function sanitizePhoneForImport(
        ?string $value,
        string $fieldLabel,
        int $rowNumber,
        string $errorKey = 'csv_file',
    ): ?string {
        $normalized = trim(self::normalizeText($value));
        if ($normalized === '') {
            return null;
        }

        if (self::hasHtmlTag($normalized)) {
            throw ValidationException::withMessages([
                $errorKey => ["{$rowNumber}行目の「{$fieldLabel}」にHTMLタグが含まれています。"],
            ]);
        }

        if (preg_match('/^[\t\r\n]|^[\s\x00-\x1F]*[=\-@]/u', $normalized) === 1) {
            throw ValidationException::withMessages([
                $errorKey => ["{$rowNumber}行目の「{$fieldLabel}」に不正な先頭記号が含まれています。"],
            ]);
        }

        // 全角数字・ハイフン・プラス・括弧・スペースを半角へ正規化
        $converted = mb_convert_kana($normalized, 'as', 'UTF-8');
        $converted = str_replace(['ー', '−', '―', '‐', 'ｰ', '（', '）', '＋', '　'], ['-', '-', '-', '-', '-', '(', ')', '+', ' '], $converted);
        $converted = trim((string) preg_replace('/\s+/', ' ', $converted));

        if (preg_match('/^\+?[0-9\-\(\)\s]+$/', $converted) !== 1) {
            throw ValidationException::withMessages([
                $errorKey => ["{$rowNumber}行目の「{$fieldLabel}」に使用できない文字が含まれています（数字・ハイフン・括弧・先頭+のみ可）。"],
            ]);
        }

        return $converted;
    }

    /**
     * 数値セルの取込用厳密検証・正規化
     *
     * @throws ValidationException
     */
    public static function sanitizeNumericForImport(
        ?string $value,
        string $fieldLabel,
        int $rowNumber,
        bool $allowDecimal = false,
        bool $allowNegative = false,
        string $errorKey = 'csv_file',
    ): ?string {
        $normalized = trim(self::normalizeText($value));
        if ($normalized === '') {
            return null;
        }

        $converted = mb_convert_kana($normalized, 'as', 'UTF-8');
        $converted = trim(str_replace(',', '', $converted));

        if (preg_match('/^[=+@\t\r\n]/', $converted) === 1) {
            throw ValidationException::withMessages([
                $errorKey => ["{$rowNumber}行目の「{$fieldLabel}」に数式記号が含まれています。"],
            ]);
        }

        $signPattern = $allowNegative ? '-?' : '';
        $pattern = $allowDecimal
            ? '/^'.$signPattern.'\d+(?:\.\d+)?$/'
            : '/^'.$signPattern.'\d+$/';

        if (preg_match($pattern, $converted) !== 1) {
            throw ValidationException::withMessages([
                $errorKey => ["{$rowNumber}行目の「{$fieldLabel}」は正しい数値形式で入力してください。"],
            ]);
        }

        return $converted;
    }
}
