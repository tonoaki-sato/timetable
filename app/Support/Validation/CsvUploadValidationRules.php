<?php

namespace App\Support\Validation;

class CsvUploadValidationRules
{
    /**
     * アップロードCSVの共通バリデーションルール
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(int $maxFileSizeKb = 5120): array
    {
        return [
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:'.$maxFileSizeKb],
        ];
    }

    /**
     * 共通バリデーションメッセージ
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'csv_file.required' => '取り込むCSVファイルを選択してください。',
            'csv_file.file' => '有効なファイルを選択してください。',
            'csv_file.mimes' => 'CSV形式（.csv または .txt）のファイルを選択してください。',
            'csv_file.max' => 'CSVファイルサイズが許可上限を超えています。',
        ];
    }

    /**
     * 属性名の日本語化
     *
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'csv_file' => 'CSVファイル',
        ];
    }
}
