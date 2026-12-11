<?php

namespace App\Actions\Equipment;

use App\Enums\EquipmentType;
use App\Models\Staff;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\LocationRepositoryInterface;
use App\Services\EquipmentService;
use App\Support\Csv\CsvCellSanitizer;
use App\Support\Csv\CsvImportOptions;
use App\Support\Csv\CsvImportReader;
use App\Support\Validation\EquipmentValidationRules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ImportEquipmentsCsvAction
{
    public function __construct(
        protected EquipmentRepositoryInterface $equipmentRepository,
        protected LocationRepositoryInterface $locationRepository,
        protected EquipmentService $equipmentService,
    ) {}

    /**
     * CSVファイルから資機材マスターを一括取り込み（共通セキュリティ検証＋全行検証＋トランザクション・8列形式）
     *
     * @return array{created: int, updated: int, total: int}
     *
     * @throws ValidationException
     */
    public function execute(UploadedFile $file, ?int $userId = null): array
    {
        $options = new CsvImportOptions(maxFileSizeKb: 2048);
        $rows = CsvImportReader::read($file, $options);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'csv_file' => 'CSVファイルにデータ行が含まれていません。',
            ]);
        }

        $firstRow = $rows[0];
        $hasHeader = isset($firstRow[0]) && (
            trim($firstRow[0]) === 'ID'
            || str_contains($firstRow[0], '備品名')
            || (isset($firstRow[1]) && str_contains($firstRow[1], '備品名'))
        );

        $dataRows = $hasHeader ? array_slice($rows, 1) : $rows;

        if ($dataRows === []) {
            throw ValidationException::withMessages([
                'csv_file' => '取り込み対象のデータ行がありません（ヘッダー行のみ）。',
            ]);
        }

        $attributes = EquipmentValidationRules::attributes();
        $locationIdByName = $this->locationRepository->getNameIdMap();
        $staffIdByName = Staff::query()->pluck('id', 'name')->map(static fn (mixed $id): int => (int) $id)->all();

        $validatedRows = [];
        $errors = [];

        foreach ($dataRows as $index => $row) {
            $lineNumber = $hasHeader ? $index + 2 : $index + 1;

            if (count($row) < 8) {
                $errors[] = "{$lineNumber}行目: 列数が不足しています（8列形式のCSVを指定してください）。";

                continue;
            }

            try {
                $rawId = trim((string) ($row[0] ?? ''));
                $name = CsvCellSanitizer::sanitizeTextForImport($row[1] ?? '', '備品名', $lineNumber);
                $rawSpecification = CsvCellSanitizer::sanitizeTextForImport($row[2] ?? '', '規格・寸法', $lineNumber);
                $specification = $rawSpecification !== '' ? $rawSpecification : null;
                $rawType = CsvCellSanitizer::sanitizeTextForImport($row[3] ?? '', '区分', $lineNumber);
                $normalizedType = $this->normalizeType($rawType);
                $isRental = $normalizedType === EquipmentType::Rental->value;
                $isPersonal = $normalizedType === EquipmentType::Personal->value;
                $rawUnit = CsvCellSanitizer::sanitizeTextForImport($row[4] ?? '', '単位', $lineNumber);
                $unit = $rawUnit !== '' ? $rawUnit : '個';
                $rawStorage = CsvCellSanitizer::sanitizeTextForImport($row[5] ?? '', '保管場所', $lineNumber);
                $rawOwner = CsvCellSanitizer::sanitizeTextForImport($row[6] ?? '', '所有者', $lineNumber);
                $rawDescription = CsvCellSanitizer::sanitizeTextForImport($row[7] ?? '', '備考', $lineNumber);
                $description = $rawDescription !== '' ? $rawDescription : null;
            } catch (ValidationException $e) {
                foreach ($e->errors()['csv_file'] ?? [$e->getMessage()] as $msg) {
                    $errors[] = $msg;
                }

                continue;
            }

            $storageError = null;
            if ($isRental || $rawStorage === '') {
                $storageLocationId = null;
            } elseif (array_key_exists($rawStorage, $locationIdByName)) {
                $storageLocationId = $locationIdByName[$rawStorage];
            } else {
                $storageLocationId = null;
                $storageError = "{$lineNumber}行目: 保管場所「{$rawStorage}」は拠点マスターに登録されていません。";
            }

            $ownerError = null;
            if (! $isPersonal || $rawOwner === '') {
                $ownerStaffId = null;
            } elseif (ctype_digit($rawOwner) && in_array((int) $rawOwner, $staffIdByName, true)) {
                $ownerStaffId = (int) $rawOwner;
            } elseif (array_key_exists($rawOwner, $staffIdByName)) {
                $ownerStaffId = $staffIdByName[$rawOwner];
            } else {
                $ownerStaffId = null;
                $ownerError = "{$lineNumber}行目: 所有者「{$rawOwner}」はスタッフマスターに登録されていません。";
            }

            $payload = [
                'name' => $name,
                'specification' => $specification,
                'type' => $normalizedType,
                'unit' => $unit,
                'storage_location_id' => $storageLocationId,
                'owner_staff_id' => $ownerStaffId,
                'description' => $description,
            ];

            $rowId = ctype_digit($rawId) ? (int) $rawId : null;
            $rules = EquipmentValidationRules::rules(type: $normalizedType);
            $validator = Validator::make($payload, $rules, [], $attributes);

            if ($storageError !== null || $ownerError !== null || $validator->fails()) {
                if ($storageError !== null) {
                    $errors[] = $storageError;
                }
                if ($ownerError !== null) {
                    $errors[] = $ownerError;
                }
                foreach ($validator->errors()->all() as $msg) {
                    $errors[] = "{$lineNumber}行目: {$msg}";
                }

                continue;
            }

            $validatedRows[] = [
                'id' => $rowId,
                'data' => $validator->validated(),
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'csv_file' => $errors,
            ]);
        }

        return DB::transaction(function () use ($validatedRows, $userId): array {
            $existingAll = $this->equipmentRepository->getAllOrdered();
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
                    $this->equipmentService->updateEquipment($target, $row['data']);
                    $updated++;
                } else {
                    $createdEquipment = $this->equipmentService->createEquipment($row['data'], $userId);
                    $byId->put($createdEquipment->id, $createdEquipment);
                    $byName->put($createdEquipment->name, $createdEquipment);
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

    /**
     * 区分文字列（キーまたは日本語表記）をEnum値へ正規化
     */
    protected function normalizeType(string $raw): string
    {
        $val = trim($raw);
        foreach (EquipmentType::cases() as $case) {
            if (in_array($val, [$case->value, $case->label(), $case->shortLabel()], true)) {
                return $case->value;
            }
        }

        return match ($val) {
            '実行委員会', '実行委員会管理', '実行委員会備品' => EquipmentType::Committee->value,
            'イベント会社', 'イベント会社レンタル', 'レンタル', 'レンタル機材' => EquipmentType::Rental->value,
            '私物', '個人持込', '個人持込機材' => EquipmentType::Personal->value,
            default => $val,
        };
    }
}
