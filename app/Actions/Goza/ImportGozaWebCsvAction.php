<?php

namespace App\Actions\Goza;

use App\Enums\EquipmentCategory;
use App\Enums\Goza\GozaApplicationSource;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaContactMethod;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\Goza\GozaMemberType;
use App\Enums\Goza\GozaNotificationStatus;
use App\Models\FestivalEdition;
use App\Models\GozaRentalItem;
use App\Models\Vendor;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Repositories\Contracts\GozaMasterRepositoryInterface;
use App\Repositories\Contracts\VendorRepositoryInterface;
use App\Services\GozaFeeCalculatorService;
use App\Support\Csv\CsvCellSanitizer;
use App\Support\Csv\CsvImportOptions;
use App\Support\Csv\CsvImportReader;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportGozaWebCsvAction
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

    public function __construct(
        protected GozaApplicationRepositoryInterface $applicationRepository,
        protected GozaMasterRepositoryInterface $gozaMasterRepository,
        protected VendorRepositoryInterface $vendorRepository,
        protected GozaFeeCalculatorService $feeCalculator,
    ) {}

    /**
     * 28項目CSVを安全パース・クレンジング検証し、プレビュー用行配列を生成
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws ValidationException
     */
    public function preview(FestivalEdition $edition, UploadedFile $file): array
    {
        $options = new CsvImportOptions(
            maxRows: 1000,
            maxColumns: 35,
            maxCellLength: 4000,
            maxFileSizeKb: 5120,
        );

        $rows = CsvImportReader::read($file, $options);
        if (count($rows) < 2) {
            throw ValidationException::withMessages([
                'csv_file' => ['CSVファイルにヘッダー行およびデータ行が含まれていません。'],
            ]);
        }

        $headerRow = array_map(static fn (string $h): string => trim($h), $rows[0]);
        $columnIndexMap = $this->resolveHeaderMap($headerRow);

        $existingExternalIds = array_flip($this->applicationRepository->findExistingExternalCsvIds($edition->id));
        $allVendors = Vendor::with(['evaluations'])->orderBy('id')->get();
        $rentalItemsByCategory = $this->mapRentalItemsByEquipmentCategory();
        $weightRentalItems = $this->getActiveWeightRentalItems();
        $singleWeightItem = collect($weightRentalItems)->first(static fn (GozaRentalItem $item): bool => (int) $item->unit_pack_size === 1);

        $seenIdsInFile = [];
        $previewRows = [];
        $errors = [];

        foreach (array_slice($rows, 1) as $index => $rawRow) {
            $rowNumber = $index + 2;
            $get = static fn (string $col) => (string) ($rawRow[$columnIndexMap[$col]] ?? '');

            try {
                $externalCsvId = CsvCellSanitizer::sanitizeTextForImport($get('ID'), 'ID', $rowNumber);
                $appliedAtRaw = CsvCellSanitizer::sanitizeTextForImport($get('申込日時'), '申込日時', $rowNumber);
                $sourceRaw = CsvCellSanitizer::sanitizeTextForImport($get('種別'), '種別', $rowNumber);
                $memberRaw = CsvCellSanitizer::sanitizeTextForImport($get('区分'), '区分', $rowNumber);
                $contactPerson = CsvCellSanitizer::sanitizeTextForImport($get('出店責任者'), '出店責任者', $rowNumber);
                $vendorName = CsvCellSanitizer::sanitizeTextForImport($get('屋号'), '屋号', $rowNumber);
                $address = CsvCellSanitizer::sanitizeTextForImport($get('住所'), '住所', $rowNumber);
                $phone = CsvCellSanitizer::sanitizePhoneForImport($get('電話'), '電話', $rowNumber);
                $email = CsvCellSanitizer::sanitizeTextForImport($get('メール'), 'メール', $rowNumber);
                $proxyName = CsvCellSanitizer::sanitizeTextForImport($get('代理者'), '代理者', $rowNumber);
                $staffCountRaw = CsvCellSanitizer::sanitizeNumericForImport($get('出店予定人数'), '出店予定人数', $rowNumber);
                $rosterSubmittedRaw = CsvCellSanitizer::sanitizeTextForImport($get('参加者名簿提出済み'), '参加者名簿提出済み', $rowNumber);
                $participantNames = CsvCellSanitizer::sanitizeTextForImport($get('参加者氏名'), '参加者氏名', $rowNumber);
                $recommenderName = CsvCellSanitizer::sanitizeTextForImport($get('紹介者'), '紹介者', $rowNumber);
                $categoryRaw = CsvCellSanitizer::sanitizeTextForImport($get('店舗種類'), '店舗種類', $rowNumber);
                $itemsSummary = CsvCellSanitizer::sanitizeTextForImport($get('品目'), '品目', $rowNumber);
                $itemDetails = CsvCellSanitizer::sanitizeTextForImport($get('詳細説明'), '詳細説明', $rowNumber);
                $heatingRaw = CsvCellSanitizer::sanitizeTextForImport($get('加熱機器'), '加熱機器', $rowNumber);
                $boothUnitsRaw = CsvCellSanitizer::sanitizeNumericForImport($get('区画数'), '区画数', $rowNumber, allowDecimal: true);
                $tarpQtyRaw = CsvCellSanitizer::sanitizeNumericForImport($get('タープテント'), 'タープテント', $rowNumber);
                $weightQtyRaw = CsvCellSanitizer::sanitizeNumericForImport($get('ウエイト'), 'ウエイト', $rowNumber);
                $tableQtyRaw = CsvCellSanitizer::sanitizeNumericForImport($get('机'), '机', $rowNumber);
                $chairQtyRaw = CsvCellSanitizer::sanitizeNumericForImport($get('椅子'), '椅子', $rowNumber);
                $csvBoothFeeRaw = CsvCellSanitizer::sanitizeNumericForImport($get('出店料小計'), '出店料小計', $rowNumber);
                $csvRentalFeeRaw = CsvCellSanitizer::sanitizeNumericForImport($get('レンタル小計'), 'レンタル小計', $rowNumber);
                $csvTotalFeeRaw = CsvCellSanitizer::sanitizeNumericForImport($get('合計金額'), '合計金額', $rowNumber);
                $memo = CsvCellSanitizer::sanitizeTextForImport($get('ご相談メモ'), 'ご相談メモ', $rowNumber);
                $confirmedRaw = CsvCellSanitizer::sanitizeTextForImport($get('確認済み'), '確認済み', $rowNumber);
            } catch (ValidationException $e) {
                foreach ($e->errors()['csv_file'] ?? [$e->getMessage()] as $msg) {
                    $errors[] = $msg;
                }

                continue;
            }

            $source = $sourceRaw === '手動'
                ? GozaApplicationSource::ExternalManual
                : GozaApplicationSource::ExternalWeb;
            $memberType = str_contains($memberRaw, '加盟')
                ? GozaMemberType::Member
                : GozaMemberType::General;

            [$boothCategory, $foodHygieneType] = $this->resolveBoothCategoryAndHygiene($categoryRaw);
            $fireUsageType = $this->resolveFireUsageType($heatingRaw);
            $boothUnits = $boothUnitsRaw !== null && (float) $boothUnitsRaw > 0
                ? round((float) $boothUnitsRaw, 1)
                : 1.0;

            $tarpQty = (int) ($tarpQtyRaw ?? 0);
            $weightQty = (int) ($weightQtyRaw ?? 0);
            $tableQty = (int) ($tableQtyRaw ?? 0);
            $chairQty = (int) ($chairQtyRaw ?? 0);

            $csvBoothFee = $csvBoothFeeRaw !== null ? (int) $csvBoothFeeRaw : null;
            $csvRentalFee = $csvRentalFeeRaw !== null ? (int) $csvRentalFeeRaw : null;
            $csvTotalFee = $csvTotalFeeRaw !== null ? (int) $csvTotalFeeRaw : null;

            $weightItem = $this->resolveWeightRentalItemForCsvRow(
                $weightRentalItems,
                $weightQty,
                $tarpQty,
                $tableQty,
                $chairQty,
                $rentalItemsByCategory,
                $csvRentalFee,
            );

            $equipmentRequests = [];
            foreach ([
                EquipmentCategory::GozaTarpTent->value => $tarpQty,
                EquipmentCategory::GozaTable->value => $tableQty,
                EquipmentCategory::GozaChair->value => $chairQty,
            ] as $eqCat => $qty) {
                if ($qty > 0 && isset($rentalItemsByCategory[$eqCat])) {
                    $equipmentRequests[] = [
                        'goza_rental_item_id' => $rentalItemsByCategory[$eqCat]->id,
                        'requested_qty' => $qty,
                    ];
                }
            }
            if ($weightQty > 0 && $weightItem !== null) {
                $equipmentRequests[] = [
                    'goza_rental_item_id' => $weightItem->id,
                    'requested_qty' => $weightQty,
                ];
            }

            $bundledScreenQty = 0;
            $tarpRentalItem = $rentalItemsByCategory[EquipmentCategory::GozaTarpTent->value] ?? null;
            if (
                $boothCategory === GozaBoothCategory::FoodOnsiteCooking
                && $tarpQty > 0
                && $tarpRentalItem?->bundled_rental_item_id !== null
            ) {
                $equipmentRequests[] = [
                    'goza_rental_item_id' => $tarpRentalItem->bundled_rental_item_id,
                    'requested_qty' => $tarpQty,
                ];
                $bundledScreenQty = $tarpQty;
            }

            $feeCalc = $this->feeCalculator->calculate(
                $memberType,
                [['booth_category' => $boothCategory->value, 'booth_units' => $boothUnits]],
                $equipmentRequests,
            );

            $isDuplicateInDb = $externalCsvId !== '' && isset($existingExternalIds[$externalCsvId]);
            $isDuplicateInFile = $externalCsvId !== '' && isset($seenIdsInFile[$externalCsvId]);
            if ($externalCsvId !== '') {
                $seenIdsInFile[$externalCsvId] = true;
            }
            $isDuplicate = $isDuplicateInDb || $isDuplicateInFile;

            $isTestCandidate = $this->detectTestCandidate($vendorName, $contactPerson, $itemsSummary, $memo, $email);
            $warnings = $this->buildRowWarnings(
                $phone,
                $proxyName,
                $tarpQty,
                $weightQty,
                $weightItem,
                $singleWeightItem,
                $memo,
                $csvBoothFee,
                $feeCalc->boothFeeSubtotal,
                $csvRentalFee,
                $feeCalc->rentalFeeSubtotal,
                $csvTotalFee,
                $feeCalc->totalFee,
                $isDuplicateInDb,
                $isDuplicateInFile,
            );

            $matchedVendor = $this->findBestVendorMatch($allVendors, $vendorName, $phone, $email, $contactPerson);
            if ($matchedVendor !== null && $matchedVendor->is_watchlisted) {
                $warnings[] = '⚠️ 既存出店者に「要注意・出禁フラグ」が設定されています';
            }

            $defaultAction = 'import';
            if ($isDuplicate) {
                $defaultAction = 'skip';
            } elseif ($isTestCandidate) {
                $defaultAction = 'test_excluded';
            }

            $previewRows[] = [
                'row_index' => $index,
                'line_number' => $rowNumber,
                'external_csv_id' => $externalCsvId !== '' ? $externalCsvId : null,
                'applied_at' => $this->parseAppliedAt($appliedAtRaw),
                'source' => $source->value,
                'source_label' => $source->shortLabel(),
                'member_type' => $memberType->value,
                'member_type_label' => $memberType->shortLabel(),
                'contact_person' => $contactPerson,
                'vendor_name' => $vendorName !== '' ? $vendorName : ($contactPerson !== '' ? $contactPerson : "名称未設定(#{$rowNumber})"),
                'address' => $address,
                'phone' => $phone,
                'email' => $email,
                'proxy_name' => $proxyName,
                'expected_staff_count' => $staffCountRaw !== null ? (int) $staffCountRaw : null,
                'participant_list_submitted' => $this->parseBool($rosterSubmittedRaw),
                'participant_names' => $participantNames,
                'recommender_name' => $recommenderName,
                'booth_category' => $boothCategory->value,
                'booth_category_label' => $boothCategory->shortLabel(),
                'food_hygiene_type' => $foodHygieneType->value,
                'fire_usage_type' => $fireUsageType->value,
                'heating_equipment_details' => $heatingRaw,
                'items_summary' => $itemsSummary,
                'item_details' => $itemDetails,
                'booth_units' => $boothUnits,
                'tarp_qty' => $tarpQty,
                'bundled_screen_qty' => $bundledScreenQty,
                'weight_qty' => $weightQty,
                'weight_rental_item_id' => $weightItem?->id,
                'weight_unit_label' => $weightItem?->unit_label ?? '個',
                'weight_unit_pack_size' => (int) ($weightItem?->unit_pack_size ?? 1),
                'table_qty' => $tableQty,
                'chair_qty' => $chairQty,
                'equipment_requests' => $equipmentRequests,
                'csv_booth_fee' => $csvBoothFee,
                'csv_rental_fee' => $csvRentalFee,
                'csv_total_fee' => $csvTotalFee,
                'calculated_booth_fee' => $feeCalc->boothFeeSubtotal,
                'calculated_rental_fee' => $feeCalc->rentalFeeSubtotal,
                'calculated_total_fee' => $feeCalc->totalFee,
                'fee_lines' => $feeCalc->lines,
                'fee_equipments' => $feeCalc->equipments,
                'consultation_memo' => $memo,
                'is_confirmed' => $this->parseBool($confirmedRaw),
                'is_duplicate' => $isDuplicate,
                'is_test_candidate' => $isTestCandidate,
                'warnings' => $warnings,
                'matched_vendor_id' => $matchedVendor?->id,
                'matched_vendor_name' => $matchedVendor?->name,
                'matched_vendor_watchlisted' => (bool) ($matchedVendor?->is_watchlisted ?? false),
                'default_action' => $defaultAction,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'csv_file' => $errors,
            ]);
        }

        return $previewRows;
    }

    /**
     * プレビュー行を単一トランザクションで一括登録する
     *
     * @param  array<int, array<string, mixed>>  $previewRows
     * @param  array<int, array{action?: string, vendor_id?: int|string|null, weight_rental_item_id?: int|string|null}>  $decisions
     * @return array{imported: int, test_excluded: int, skipped: int}
     */
    public function commit(FestivalEdition $edition, array $previewRows, array $decisions): array
    {
        return DB::transaction(function () use ($edition, $previewRows, $decisions): array {
            $existingExternalIds = array_flip($this->applicationRepository->findExistingExternalCsvIds($edition->id));
            $weightRentalItemsById = collect($this->getActiveWeightRentalItems())->keyBy('id');
            $weightItemIds = $weightRentalItemsById->keys()->map(static fn (mixed $id): int => (int) $id)->all();
            $nextNumber = $this->extractNextSequenceNumber($edition);
            $prefix = "GZ-{$edition->year}-";

            $imported = 0;
            $testExcluded = 0;
            $skipped = 0;

            foreach ($previewRows as $row) {
                $rowIndex = (int) ($row['row_index'] ?? 0);
                $decision = $decisions[$rowIndex] ?? [];
                $action = (string) ($decision['action'] ?? $row['default_action'] ?? 'import');

                $externalCsvId = $row['external_csv_id'] ?? null;
                if (($row['is_duplicate'] ?? false) || ($externalCsvId !== null && isset($existingExternalIds[$externalCsvId]))) {
                    $skipped++;

                    continue;
                }

                if ($action === 'skip') {
                    $skipped++;

                    continue;
                }

                if ($externalCsvId !== null) {
                    $existingExternalIds[$externalCsvId] = true;
                }

                $vendorId = isset($decision['vendor_id']) && $decision['vendor_id'] !== ''
                    ? (int) $decision['vendor_id']
                    : ($row['matched_vendor_id'] ?? null);

                $isTest = $action === 'test_excluded';
                if (! $isTest) {
                    $vendor = $vendorId !== null ? Vendor::find($vendorId) : null;
                    if ($vendor === null) {
                        $vendor = $this->vendorRepository->create([
                            'name' => $row['vendor_name'],
                            'member_type' => $row['member_type'],
                            'contact_person' => $row['contact_person'] !== '' ? $row['contact_person'] : null,
                            'contact' => $row['phone'],
                            'email' => $row['email'] !== '' ? $row['email'] : null,
                            'contact_method' => $row['email'] !== ''
                                ? GozaContactMethod::Email->value
                                : GozaContactMethod::PhoneOnly->value,
                            'address' => $row['address'] !== '' ? $row['address'] : null,
                        ]);
                    }
                    $vendorId = $vendor->id;
                }

                $appCode = $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
                $nextNumber++;

                $status = $isTest
                    ? GozaApplicationStatus::TestExcluded->value
                    : GozaApplicationStatus::Received->value;

                $boothFeeSubtotal = (int) $row['calculated_booth_fee'];
                $rentalFeeSubtotal = (int) $row['calculated_rental_fee'];
                $totalFee = (int) $row['calculated_total_fee'];
                $feeLines = $row['fee_lines'] ?? [];
                $feeEquipments = $row['fee_equipments'] ?? [];

                $weightQty = (int) ($row['weight_qty'] ?? 0);
                $overrideWeightItemId = isset($decision['weight_rental_item_id']) && $decision['weight_rental_item_id'] !== ''
                    ? (int) $decision['weight_rental_item_id']
                    : null;

                if (
                    $weightQty > 0
                    && $overrideWeightItemId !== null
                    && $overrideWeightItemId !== ($row['weight_rental_item_id'] ?? null)
                    && $weightRentalItemsById->has($overrideWeightItemId)
                ) {
                    $updatedEquipmentRequests = [];
                    $replacedWeight = false;
                    foreach ($row['equipment_requests'] ?? [] as $eqReq) {
                        $reqId = (int) ($eqReq['goza_rental_item_id'] ?? 0);
                        if (in_array($reqId, $weightItemIds, true)) {
                            if (! $replacedWeight) {
                                $updatedEquipmentRequests[] = [
                                    'goza_rental_item_id' => $overrideWeightItemId,
                                    'requested_qty' => $weightQty,
                                ];
                                $replacedWeight = true;
                            }

                            continue;
                        }
                        $updatedEquipmentRequests[] = $eqReq;
                    }
                    if (! $replacedWeight) {
                        $updatedEquipmentRequests[] = [
                            'goza_rental_item_id' => $overrideWeightItemId,
                            'requested_qty' => $weightQty,
                        ];
                    }

                    $recalc = $this->feeCalculator->calculate(
                        GozaMemberType::from((string) $row['member_type']),
                        [['booth_category' => $row['booth_category'], 'booth_units' => $row['booth_units']]],
                        $updatedEquipmentRequests,
                    );

                    $boothFeeSubtotal = $recalc->boothFeeSubtotal;
                    $rentalFeeSubtotal = $recalc->rentalFeeSubtotal;
                    $totalFee = $recalc->totalFee;
                    $feeLines = $recalc->lines;
                    $feeEquipments = $recalc->equipments;
                }

                $application = $this->applicationRepository->create([
                    'festival_edition_id' => $edition->id,
                    'vendor_id' => $vendorId,
                    'application_code' => $appCode,
                    'source' => $row['source'],
                    'external_csv_id' => $externalCsvId,
                    'member_type' => $row['member_type'],
                    'proxy_name' => $row['proxy_name'] !== '' ? $row['proxy_name'] : null,
                    'expected_staff_count' => $row['expected_staff_count'],
                    'participant_list_submitted' => (bool) ($row['participant_list_submitted'] ?? false),
                    'participant_names' => $row['participant_names'] !== '' ? $row['participant_names'] : null,
                    'recommender_name' => $row['recommender_name'] !== '' ? $row['recommender_name'] : null,
                    'items_summary' => $row['items_summary'] !== '' ? $row['items_summary'] : null,
                    'item_details' => $row['item_details'] !== '' ? $row['item_details'] : null,
                    'food_hygiene_type' => $row['food_hygiene_type'],
                    'fire_usage_type' => $row['fire_usage_type'],
                    'heating_equipment_details' => $row['heating_equipment_details'] !== '' ? $row['heating_equipment_details'] : null,
                    'needs_three_side_screen' => $row['booth_category'] === GozaBoothCategory::FoodOnsiteCooking->value,
                    'agreed_rules' => true,
                    'total_booth_units' => $row['booth_units'],
                    'booth_fee_subtotal' => $boothFeeSubtotal,
                    'rental_fee_subtotal' => $rentalFeeSubtotal,
                    'fee_adjustment' => 0,
                    'total_fee' => $totalFee,
                    'status' => $status,
                    'is_confirmed' => (bool) ($row['is_confirmed'] ?? false),
                    'notification_status' => GozaNotificationStatus::Pending->value,
                    'consultation_memo' => $row['consultation_memo'] !== '' ? $row['consultation_memo'] : null,
                    'applied_at' => $row['applied_at'],
                ]);

                foreach ($feeLines as $line) {
                    $application->lines()->create($line);
                }

                foreach ($feeEquipments as $equip) {
                    $application->equipments()->create($equip);
                }

                if ($isTest) {
                    $testExcluded++;
                } else {
                    $imported++;
                }
            }

            return [
                'imported' => $imported,
                'test_excluded' => $testExcluded,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * @param  array<int, string>  $headerRow
     * @return array<string, int>
     */
    protected function resolveHeaderMap(array $headerRow): array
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
     * @return array{0: GozaBoothCategory, 1: GozaFoodHygieneType}
     */
    protected function resolveBoothCategoryAndHygiene(string $raw): array
    {
        if (str_contains($raw, 'C') || str_contains($raw, '現地') || str_contains($raw, '調理') || str_contains($raw, '区分B')) {
            return [GozaBoothCategory::FoodOnsiteCooking, GozaFoodHygieneType::OnsiteCooking];
        }

        if (str_contains($raw, 'B') || str_contains($raw, '仕入') || str_contains($raw, '食品') || str_contains($raw, '区分A')) {
            return [GozaBoothCategory::FoodPrepackaged, GozaFoodHygieneType::Prepackaged];
        }

        return [GozaBoothCategory::General, GozaFoodHygieneType::None];
    }

    protected function resolveFireUsageType(string $heatingRaw): GozaFireUsageType
    {
        $trimmed = trim($heatingRaw);
        if ($trimmed === '' || preg_match('/^(なし|無し|無|使用しない|なし（.*）)$/u', $trimmed) === 1) {
            return GozaFireUsageType::None;
        }

        $hasFireKeywords = preg_match('/ガス|コンロ|プロパン|LP|カセット|炭|七輪|火気|バーナー|フライヤー|発電機/u', $trimmed) === 1;
        $hasElectricKeywords = preg_match('/電気|IH|かき氷|ホットプレート|電子レンジ|保温器|コーヒー/u', $trimmed) === 1;

        if ($hasElectricKeywords && ! $hasFireKeywords) {
            return GozaFireUsageType::ElectricityOnly;
        }

        return GozaFireUsageType::Fire;
    }

    protected function detectTestCandidate(string ...$values): bool
    {
        foreach ($values as $value) {
            if ($value === '') {
                continue;
            }
            $lower = mb_strtolower($value, 'UTF-8');
            $cleaned = preg_replace('/テスト(?:申込|申し込み|送信)?では(?:あり|ござい)ません|テストではない/u', '', $lower) ?? $lower;

            if (preg_match('/テスト|てすと|test|ダミー|dummy|動作確認/u', $cleaned) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    protected function buildRowWarnings(
        ?string $phone,
        string $proxyName,
        int $tarpQty,
        int $weightQty,
        ?GozaRentalItem $weightItem,
        ?GozaRentalItem $singleWeightItem,
        string $memo,
        ?int $csvBoothFee,
        int $calculatedBoothFee,
        ?int $csvRentalFee,
        int $calculatedRentalFee,
        ?int $csvTotalFee,
        int $calculatedTotalFee,
        bool $isDuplicateInDb,
        bool $isDuplicateInFile,
    ): array {
        $warnings = [];

        if ($isDuplicateInDb) {
            $warnings[] = '同一外部IDが既に取り込み済みのため重複スキップ対象です';
        } elseif ($isDuplicateInFile) {
            $warnings[] = '同じCSVファイル内に同一外部IDが重複しています';
        }

        if ($phone === null) {
            $warnings[] = '電話番号が空欄です';
        }

        $digitsInProxy = preg_replace('/\D/', '', $proxyName) ?? '';
        if ($proxyName !== '' && strlen($digitsInProxy) >= 8) {
            $warnings[] = '代理者欄に電話番号らしき数値が入力されています（要確認）';
        }

        if ($tarpQty > 0 && $weightQty === 0) {
            $unitHint = $weightItem !== null
                ? "（現行単位: {$weightItem->unit_label} / 1{$weightItem->unit_label}=実数{$weightItem->unit_pack_size}）"
                : '';
            $warnings[] = "タープテント希望ありですがウエイト数量が0です{$unitHint}";
        } elseif (
            $weightQty > 0
            && $weightItem !== null
            && $weightItem->unit_pack_size > 1
            && ($weightQty >= 20 || ($weightQty >= 4 && ($tarpQty === 0 || $weightQty > $tarpQty * 2)))
        ) {
            $actualCount = $weightQty * $weightItem->unit_pack_size;
            $weightSubtotal = number_format($weightQty * (int) $weightItem->unit_price);
            $singleHint = $singleWeightItem !== null
                ? "単品（{$weightQty}{$singleWeightItem->unit_label}＝".number_format($weightQty * (int) $singleWeightItem->unit_price).'円）'
                : "単品（{$weightQty}個）";
            $warnings[] = "ウエイト申込 {$weightQty}{$weightItem->unit_label}（実数換算 {$actualCount}個 / {$weightSubtotal}円）— {$singleHint}のつもりで誤入力していないか確認してください";
        }

        if ($memo !== '' && preg_match('/混在|複数|2区分|半区画|0\.5|テーブル|キャンセル/u', $memo) === 1) {
            $warnings[] = 'ご相談メモに区分混在・区画調整等の要望があります（取込後に明細補完推奨）';
        }

        $hasSubtotalDiff = false;
        if ($csvBoothFee !== null && $csvBoothFee !== $calculatedBoothFee) {
            $diff = $calculatedBoothFee - $csvBoothFee;
            $sign = $diff > 0 ? '+' : '';
            $warnings[] = "出店料再計算差異あり（CSV: {$csvBoothFee}円 vs 計算: {$calculatedBoothFee}円 / {$sign}{$diff}円）";
            $hasSubtotalDiff = true;
        }
        if ($csvRentalFee !== null && $csvRentalFee !== $calculatedRentalFee) {
            $diff = $calculatedRentalFee - $csvRentalFee;
            $sign = $diff > 0 ? '+' : '';
            $warnings[] = "レンタル料再計算差異あり（CSV: {$csvRentalFee}円 vs 計算: {$calculatedRentalFee}円 / {$sign}{$diff}円）";
            $hasSubtotalDiff = true;
        }
        if (! $hasSubtotalDiff && $csvTotalFee !== null && $csvTotalFee !== $calculatedTotalFee) {
            $diff = $calculatedTotalFee - $csvTotalFee;
            $sign = $diff > 0 ? '+' : '';
            $warnings[] = "合計金額再計算差異あり（CSV: {$csvTotalFee}円 vs 計算: {$calculatedTotalFee}円 / {$sign}{$diff}円）";
        }

        return $warnings;
    }

    /**
     * @param  Collection<int, Vendor>  $vendors
     */
    protected function findBestVendorMatch(
        Collection $vendors,
        string $vendorName,
        ?string $phone,
        string $email,
        string $contactPerson,
    ): ?Vendor {
        $normalizedPhone = $phone !== null ? preg_replace('/\D/', '', $phone) : '';
        $normalizedEmail = mb_strtolower(trim($email), 'UTF-8');
        $normalizedName = mb_strtolower(preg_replace('/\s+/u', '', $vendorName) ?? '', 'UTF-8');

        foreach ($vendors as $vendor) {
            $vEmail = mb_strtolower(trim((string) $vendor->email), 'UTF-8');
            if ($normalizedEmail !== '' && $vEmail !== '' && $normalizedEmail === $vEmail) {
                return $vendor;
            }
        }

        foreach ($vendors as $vendor) {
            $vPhone = preg_replace('/\D/', '', (string) $vendor->contact) ?? '';
            if ($normalizedPhone !== '' && strlen($normalizedPhone) >= 8 && $normalizedPhone === $vPhone) {
                return $vendor;
            }
        }

        foreach ($vendors as $vendor) {
            $vName = mb_strtolower(preg_replace('/\s+/u', '', $vendor->name) ?? '', 'UTF-8');
            if ($normalizedName !== '' && $vName !== '' && $normalizedName === $vName) {
                return $vendor;
            }
        }

        if ($contactPerson !== '') {
            foreach ($vendors as $vendor) {
                if (trim((string) $vendor->contact_person) === $contactPerson && $vendorName !== '' && str_contains($vendor->name, $vendorName)) {
                    return $vendor;
                }
            }
        }

        return null;
    }

    /**
     * @return array<int, GozaRentalItem>
     */
    protected function getActiveWeightRentalItems(): array
    {
        $items = [];
        foreach ($this->gozaMasterRepository->getAllRentalItems() as $item) {
            if ($item->is_active && $item->equipment?->category === EquipmentCategory::GozaWeight->value) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * CSV行のレンタル小計から最も整合するウエイト貸出単価品目を自動判定する（4個セット 1,000円 / 単品 250円 等）
     *
     * @param  array<int, GozaRentalItem>  $weightItems
     * @param  array<string, GozaRentalItem>  $rentalItemsByCategory
     */
    protected function resolveWeightRentalItemForCsvRow(
        array $weightItems,
        int $weightQty,
        int $tarpQty,
        int $tableQty,
        int $chairQty,
        array $rentalItemsByCategory,
        ?int $csvRentalFee,
    ): ?GozaRentalItem {
        if ($weightItems === []) {
            return null;
        }

        if ($weightQty > 0 && $csvRentalFee !== null) {
            $otherRentalSubtotal =
                ($tarpQty * (int) ($rentalItemsByCategory[EquipmentCategory::GozaTarpTent->value]->unit_price ?? 0))
                + ($tableQty * (int) ($rentalItemsByCategory[EquipmentCategory::GozaTable->value]->unit_price ?? 0))
                + ($chairQty * (int) ($rentalItemsByCategory[EquipmentCategory::GozaChair->value]->unit_price ?? 0));

            $impliedWeightFee = $csvRentalFee - $otherRentalSubtotal;
            $matched = array_values(array_filter(
                $weightItems,
                static fn (GozaRentalItem $item): bool => ($weightQty * (int) $item->unit_price) === $impliedWeightFee
            ));

            if ($matched !== []) {
                foreach ($matched as $item) {
                    if ((int) $item->unit_pack_size === 4) {
                        return $item;
                    }
                }

                return $matched[0];
            }
        }

        foreach ($weightItems as $item) {
            if ((int) $item->unit_pack_size === 4) {
                return $item;
            }
        }

        return $weightItems[0];
    }

    /**
     * @return array<string, GozaRentalItem>
     */
    protected function mapRentalItemsByEquipmentCategory(): array
    {
        $map = [];
        foreach ($this->gozaMasterRepository->getAllRentalItems() as $item) {
            $category = $item->equipment?->category;
            if ($category !== null && ! isset($map[$category]) && $item->is_active) {
                $map[$category] = $item;
            }
        }

        return $map;
    }

    protected function extractNextSequenceNumber(FestivalEdition $edition): int
    {
        $code = $this->applicationRepository->generateNextApplicationCode($edition);
        $prefix = "GZ-{$edition->year}-";

        return (int) substr($code, strlen($prefix));
    }

    protected function parseBool(string $raw): bool
    {
        $v = mb_strtolower(trim($raw), 'UTF-8');

        return in_array($v, ['1', 'true', 'yes', 'はい', '済', '提出済み', '確認済み', '○'], true);
    }

    protected function parseAppliedAt(string $raw): ?Carbon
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
