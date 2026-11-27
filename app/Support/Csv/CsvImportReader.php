<?php

namespace App\Support\Csv;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class CsvImportReader
{
    /**
     * 拒否対象とする主要バイナリマジックヘッダ
     *
     * @var array<int, string>
     */
    private const BINARY_MAGIC_HEADERS = [
        '%PDF-',
        "PK\x03\x04",
        "PK\x05\x06",
        "\x7FELF",
        'MZ',
        "\x89PNG\r\n\x1A\n",
        "\xFF\xD8\xFF",
        'GIF87a',
        'GIF89a',
        "\xD0\xCF\x11\xE0",
    ];

    /**
     * アップロードCSVを検証・正規化し、RFC 4180 準拠で安全に読み込む
     *
     * @return array<int, array<int, string>>
     *
     * @throws ValidationException
     */
    public static function read(UploadedFile $file, ?CsvImportOptions $options = null, string $errorKey = 'csv_file'): array
    {
        $options ??= new CsvImportOptions;

        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath) || ! is_readable($realPath)) {
            throw ValidationException::withMessages([
                $errorKey => ['アップロードされたCSVファイルを読み取れませんでした。'],
            ]);
        }

        $raw = file_get_contents($realPath);
        if ($raw === false) {
            throw ValidationException::withMessages([
                $errorKey => ['CSVファイルの読み込みに失敗しました。'],
            ]);
        }

        // ファイルサイズ上限チェック
        $maxBytes = $options->maxFileSizeKb * 1024;
        if (strlen($raw) > $maxBytes) {
            throw ValidationException::withMessages([
                $errorKey => ["CSVファイルサイズが上限（{$options->maxFileSizeKb}KB）を超えています。"],
            ]);
        }

        // NULLバイト混入チェック（バイナリファイル偽装・切り捨て攻撃防止）
        if (str_contains($raw, "\x00")) {
            throw ValidationException::withMessages([
                $errorKey => ['バイナリデータ（NULLバイト）を含む不正なファイルは取り込めません。'],
            ]);
        }

        // バイナリマジックヘッダ検知
        foreach (self::BINARY_MAGIC_HEADERS as $signature) {
            if (str_starts_with($raw, $signature)) {
                throw ValidationException::withMessages([
                    $errorKey => ['CSVテキストではないバイナリファイルが指定されました。'],
                ]);
            }
        }

        // UTF-8 BOM 除去
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }

        // 文字コード検証と安全変換
        $utf8 = self::convertToValidatedUtf8($raw, $errorKey);

        // 改行コードをLFへ統一
        $utf8 = str_replace(["\r\n", "\r"], "\n", $utf8);

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw ValidationException::withMessages([
                $errorKey => ['一時ストリームのオープンに失敗しました。'],
            ]);
        }

        try {
            fwrite($stream, $utf8);
            rewind($stream);

            $rows = [];
            $logicalRowCount = 0;

            // RFC 4180準拠（escape引数に空文字を指定しバックスラッシュエスケープを無効化）
            while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                if ($row === [null] || $row === []) {
                    continue;
                }

                if (count($row) > $options->maxColumns) {
                    throw ValidationException::withMessages([
                        $errorKey => ["CSVの列数が上限（{$options->maxColumns}列）を超えています。"],
                    ]);
                }

                $normalizedRow = [];
                foreach ($row as $cell) {
                    $cellString = (string) ($cell ?? '');
                    if (mb_strlen($cellString, 'UTF-8') > $options->maxCellLength) {
                        throw ValidationException::withMessages([
                            $errorKey => ["1セルあたりの文字数が上限（{$options->maxCellLength}文字）を超えています。"],
                        ]);
                    }

                    $normalizedRow[] = CsvCellSanitizer::normalizeText($cellString);
                }

                // 全セル空白のみの行はスキップ
                $nonEmpty = array_filter(
                    $normalizedRow,
                    static fn (string $cell): bool => trim($cell) !== ''
                );
                if ($nonEmpty === []) {
                    continue;
                }

                $logicalRowCount++;
                if ($logicalRowCount > $options->maxRows) {
                    throw ValidationException::withMessages([
                        $errorKey => ["CSVのデータ行数が上限（{$options->maxRows}行）を超えています。"],
                    ]);
                }

                $rows[] = $normalizedRow;
            }

            return $rows;
        } finally {
            fclose($stream);
        }
    }

    /**
     * UTF-8 / SJIS-win / CP932 / EUC-JP から厳密検証付きで UTF-8 へ変換
     *
     * @throws ValidationException
     */
    private static function convertToValidatedUtf8(string $raw, string $errorKey): string
    {
        if (mb_check_encoding($raw, 'UTF-8')) {
            return $raw;
        }

        $detected = mb_detect_encoding($raw, ['SJIS-win', 'CP932', 'EUC-JP'], true);
        if ($detected === false) {
            throw ValidationException::withMessages([
                $errorKey => ['文字コードを判別できないか、不正なバイト列が含まれています（UTF-8またはShift-JISで保存してください）。'],
            ]);
        }

        $converted = @mb_convert_encoding($raw, 'UTF-8', $detected);
        if (! is_string($converted) || ! mb_check_encoding($converted, 'UTF-8')) {
            throw ValidationException::withMessages([
                $errorKey => ['CSVファイルのUTF-8変換および文字コード検証に失敗しました。'],
            ]);
        }

        return $converted;
    }
}
