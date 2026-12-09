<?php

namespace App\Support;

class StaffNameNormalizer
{
    /**
     * 氏名の前後空白を除去し、全角・連続空白を単一の半角スペースへ整形
     */
    public static function formatName(string $name): string
    {
        $normalized = preg_replace('/[\s\x{3000}]+/u', ' ', $name);

        return trim($normalized ?? $name);
    }

    /**
     * フリガナを全角カタカナへ統一し、連続空白を単一の半角スペースへ整形
     */
    public static function formatKana(?string $kana): ?string
    {
        if ($kana === null) {
            return null;
        }

        $trimmed = preg_replace('/^[\s\x{3000}]+|[\s\x{3000}]+$/u', '', $kana) ?? '';
        if ($trimmed === '') {
            return null;
        }

        $katakana = mb_convert_kana($trimmed, 'KVC', 'UTF-8');
        $collapsed = preg_replace('/[\s\x{3000}]+/u', ' ', $katakana);

        $result = trim($collapsed ?? $katakana);

        return $result === '' ? null : $result;
    }

    /**
     * 重複判定・検索照合用の比較キーを生成（全空白除去・全角カナ統一・小文字化）
     */
    public static function comparisonKey(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $converted = mb_convert_kana($value, 'KVCas', 'UTF-8');
        $stripped = preg_replace('/[\s\x{3000}]+/u', '', $converted);

        return mb_strtolower($stripped ?? $converted, 'UTF-8');
    }
}
