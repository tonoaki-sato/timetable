<?php

namespace App\Actions\Vendor;

use App\Repositories\Contracts\VendorRepositoryInterface;
use App\Support\Csv\CsvCellSanitizer;
use App\Support\Csv\CsvImportOptions;
use App\Support\Csv\CsvImportReader;
use App\Support\Validation\VendorValidationRules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ImportVendorsCsvAction
{
    public function __construct(
        protected VendorRepositoryInterface $vendorRepository
    ) {}

    /**
     * CSVファイルから出展・出店者マスターを一括取り込み（共通セキュリティ検証＋全行検証＋トランザクション）
     *
     * @return array{created: int, updated: int, total: int}
     *
     * @throws ValidationException
     */
    public function execute(UploadedFile $file): array
    {
        $options = new CsvImportOptions(maxFileSizeKb: 2048);
        $rows = CsvImportReader::read($file, $options);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'csv_file' => 'CSVファイルにデータ行が含まれていません。',
            ]);
        }

        // 先頭行がヘッダー行か判定
        $firstRow = $rows[0];
        $hasHeader = isset($firstRow[0]) && (
            trim($firstRow[0]) === 'ID'
            || str_contains($firstRow[0], '出展')
            || (isset($firstRow[1]) && str_contains($firstRow[1], '出展'))
        );

        $usesFiveColumns = count($firstRow) >= 5
            || ($hasHeader && strtoupper(trim($firstRow[0] ?? '')) === 'ID');

        $dataRows = $hasHeader ? array_slice($rows, 1) : $rows;

        if ($dataRows === []) {
            throw ValidationException::withMessages([
                'csv_file' => '取り込み対象のデータ行がありません（ヘッダー行のみ）。',
            ]);
        }

        $rules = VendorValidationRules::rules();
        $attributes = VendorValidationRules::attributes();

        $validatedRows = [];
        $errors = [];

        foreach ($dataRows as $index => $row) {
            $lineNumber = $hasHeader ? $index + 2 : $index + 1;

            try {
                if ($usesFiveColumns || count($row) >= 5) {
                    $rawId = trim((string) ($row[0] ?? ''));
                    $name = CsvCellSanitizer::sanitizeTextForImport($row[1] ?? '', '出展・出店者名', $lineNumber);
                    $contactPerson = CsvCellSanitizer::sanitizeTextForImport($row[2] ?? '', '窓口担当者', $lineNumber);
                    $contact = CsvCellSanitizer::sanitizeTextForImport($row[3] ?? '', '連絡先', $lineNumber);
                    $notes = CsvCellSanitizer::sanitizeTextForImport($row[4] ?? '', '特記事項・備考', $lineNumber);
                } else {
                    $rawId = '';
                    $name = CsvCellSanitizer::sanitizeTextForImport($row[0] ?? '', '出展・出店者名', $lineNumber);
                    $contactPerson = CsvCellSanitizer::sanitizeTextForImport($row[1] ?? '', '窓口担当者', $lineNumber);
                    $contact = CsvCellSanitizer::sanitizeTextForImport($row[2] ?? '', '連絡先', $lineNumber);
                    $notes = CsvCellSanitizer::sanitizeTextForImport($row[3] ?? '', '特記事項・備考', $lineNumber);
                }
            } catch (ValidationException $e) {
                foreach ($e->errors()['csv_file'] ?? [$e->getMessage()] as $msg) {
                    $errors[] = $msg;
                }

                continue;
            }

            $payload = [
                'name' => $name,
                'contact_person' => $contactPerson !== '' ? $contactPerson : null,
                'contact' => $contact !== '' ? $contact : null,
                'notes' => $notes !== '' ? $notes : null,
            ];

            $validator = Validator::make($payload, $rules, [], $attributes);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $msg) {
                    $errors[] = "{$lineNumber}行目: {$msg}";
                }

                continue;
            }

            $validatedRows[] = [
                'id' => ctype_digit($rawId) ? (int) $rawId : null,
                'data' => $validator->validated(),
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'csv_file' => $errors,
            ]);
        }

        return DB::transaction(function () use ($validatedRows): array {
            $existingAll = $this->vendorRepository->getAllBasic();
            $byId = $existingAll->keyBy('id');
            $byName = $existingAll->keyBy('name');

            $created = 0;
            $updated = 0;

            foreach ($validatedRows as $row) {
                $target = null;
                if ($row['id'] !== null && $byId->has($row['id'])) {
                    $target = $byId->get($row['id']);
                } elseif ($byName->has($row['data']['name'])) {
                    $target = $byName->get($row['data']['name']);
                }

                if ($target !== null) {
                    $fresh = $this->vendorRepository->updateWithoutReload($target, $row['data']);
                    $byId->put($fresh->id, $fresh);
                    $byName->put($fresh->name, $fresh);
                    $updated++;
                } else {
                    $fresh = $this->vendorRepository->create($row['data']);
                    $byId->put($fresh->id, $fresh);
                    $byName->put($fresh->name, $fresh);
                    $created++;
                }
            }

            return [
                'created' => $created,
                'updated' => $updated,
                'total' => $created + $updated,
            ];
        });
    }
}
