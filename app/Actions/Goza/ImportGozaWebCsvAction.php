<?php

namespace App\Actions\Goza;

use App\Enums\Goza\GozaApplicationSource;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaItemRole;
use App\Enums\Goza\GozaMemberType;
use App\Enums\Goza\GozaNotificationStatus;
use App\Enums\Vendor\VendorContactMethod;
use App\Models\FestivalEdition;
use App\Models\GozaItem;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Repositories\Contracts\GozaMasterRepositoryInterface;
use App\Repositories\Contracts\VendorRepositoryInterface;
use App\Services\Goza\Csv\GozaCsvRowClassifier;
use App\Services\Goza\Csv\GozaVendorMatcher;
use App\Services\Goza\Csv\GozaWebCsvParser;
use App\Services\GozaFeeCalculatorService;
use App\Support\Csv\CsvImportOptions;
use App\Support\Csv\CsvImportReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportGozaWebCsvAction
{
    public const array EXPECTED_HEADERS = GozaWebCsvParser::EXPECTED_HEADERS;

    public function __construct(
        protected GozaApplicationRepositoryInterface $applicationRepository,
        protected GozaMasterRepositoryInterface $gozaMasterRepository,
        protected VendorRepositoryInterface $vendorRepository,
        protected GozaFeeCalculatorService $feeCalculator,
        protected GozaWebCsvParser $parser,
        protected GozaCsvRowClassifier $classifier,
        protected GozaVendorMatcher $vendorMatcher,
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
        $columnIndexMap = $this->parser->resolveHeaderMap($headerRow);

        $existingExternalIds = array_flip($this->applicationRepository->findExistingExternalCsvIds($edition->id));
        $allVendors = $this->vendorRepository->getAllBasic();
        $rentalItemsByRole = $this->mapRentalItemsByRole();
        $weightRentalItems = $this->getActiveWeightRentalItems();
        $singleWeightItem = collect($weightRentalItems)->first(static fn (GozaItem $item): bool => (int) $item->unit_pack_size === 1);

        $seenIdsInFile = [];
        $previewRows = [];
        $errors = [];

        foreach (array_slice($rows, 1) as $index => $rawRow) {
            $rowNumber = $index + 2;

            try {
                $sanitized = $this->parser->sanitizeRow($rawRow, $columnIndexMap, $rowNumber);
            } catch (ValidationException $e) {
                foreach ($e->errors()['csv_file'] ?? [$e->getMessage()] as $msg) {
                    $errors[] = $msg;
                }

                continue;
            }

            $externalCsvId = (string) ($sanitized['external_csv_id'] ?? '');
            $appliedAtRaw = (string) ($sanitized['applied_at_raw'] ?? '');
            $sourceRaw = (string) ($sanitized['source_raw'] ?? '');
            $memberRaw = (string) ($sanitized['member_raw'] ?? '');
            $contactPerson = (string) ($sanitized['contact_person'] ?? '');
            $vendorName = (string) ($sanitized['vendor_name'] ?? '');
            $address = (string) ($sanitized['address'] ?? '');
            $phone = $sanitized['phone'];
            $email = (string) ($sanitized['email'] ?? '');
            $proxyName = (string) ($sanitized['proxy_name'] ?? '');
            $staffCountRaw = $sanitized['staff_count_raw'];
            $rosterSubmittedRaw = (string) ($sanitized['roster_submitted_raw'] ?? '');
            $participantNames = (string) ($sanitized['participant_names'] ?? '');
            $recommenderName = (string) ($sanitized['recommender_name'] ?? '');
            $categoryRaw = (string) ($sanitized['category_raw'] ?? '');
            $itemsSummary = (string) ($sanitized['items_summary'] ?? '');
            $itemDetails = (string) ($sanitized['item_details'] ?? '');
            $heatingRaw = (string) ($sanitized['heating_raw'] ?? '');
            $boothUnitsRaw = $sanitized['booth_units_raw'];
            $tarpQty = (int) ($sanitized['tarp_qty_raw'] ?? 0);
            $weightQty = (int) ($sanitized['weight_qty_raw'] ?? 0);
            $tableQty = (int) ($sanitized['table_qty_raw'] ?? 0);
            $chairQty = (int) ($sanitized['chair_qty_raw'] ?? 0);
            $csvBoothFee = $sanitized['csv_booth_fee_raw'] !== null ? (int) $sanitized['csv_booth_fee_raw'] : null;
            $csvRentalFee = $sanitized['csv_rental_fee_raw'] !== null ? (int) $sanitized['csv_rental_fee_raw'] : null;
            $csvTotalFee = $sanitized['csv_total_fee_raw'] !== null ? (int) $sanitized['csv_total_fee_raw'] : null;
            $memo = (string) ($sanitized['memo'] ?? '');
            $confirmedRaw = (string) ($sanitized['confirmed_raw'] ?? '');

            $source = $sourceRaw === '手動'
                ? GozaApplicationSource::ExternalManual
                : GozaApplicationSource::ExternalWeb;
            $memberType = str_contains($memberRaw, '加盟')
                ? GozaMemberType::Member
                : GozaMemberType::General;

            [$boothCategory, $foodHygieneType] = $this->classifier->resolveBoothCategoryAndHygiene($categoryRaw);
            $fireUsageType = $this->classifier->resolveFireUsageType($heatingRaw);
            $boothUnits = $boothUnitsRaw !== null && (float) $boothUnitsRaw > 0
                ? round((float) $boothUnitsRaw, 1)
                : 1.0;

            $weightItem = $this->classifier->resolveWeightRentalItemForCsvRow(
                $weightRentalItems,
                $weightQty,
                $tarpQty,
                $tableQty,
                $chairQty,
                $rentalItemsByRole,
                $csvRentalFee,
            );

            $equipmentRequests = [];
            foreach ([
                GozaItemRole::TarpTent->value => $tarpQty,
                GozaItemRole::Table->value => $tableQty,
                GozaItemRole::Chair->value => $chairQty,
            ] as $role => $qty) {
                if ($qty > 0 && isset($rentalItemsByRole[$role])) {
                    $equipmentRequests[] = [
                        'goza_item_id' => $rentalItemsByRole[$role]->id,
                        'requested_qty' => $qty,
                    ];
                }
            }
            if ($weightQty > 0 && $weightItem !== null) {
                $equipmentRequests[] = [
                    'goza_item_id' => $weightItem->id,
                    'requested_qty' => $weightQty,
                ];
            }

            $bundledScreenQty = 0;
            $tarpRentalItem = $rentalItemsByRole[GozaItemRole::TarpTent->value] ?? null;
            if (
                $boothCategory === GozaBoothCategory::FoodOnsiteCooking
                && $tarpQty > 0
                && $tarpRentalItem?->bundled_item_id !== null
            ) {
                $equipmentRequests[] = [
                    'goza_item_id' => $tarpRentalItem->bundled_item_id,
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

            $isTestCandidate = $this->classifier->detectTestCandidate($vendorName, $contactPerson, $itemsSummary, $memo, $email);
            $warnings = $this->classifier->buildRowWarnings(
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

            $matchedVendor = $this->vendorMatcher->findBestMatch($allVendors, $vendorName, $phone, $email, $contactPerson);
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
                'applied_at' => $this->parser->parseAppliedAt($appliedAtRaw),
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
                'participant_list_submitted' => $this->parser->parseBool($rosterSubmittedRaw),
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
                'is_confirmed' => $this->parser->parseBool($confirmedRaw),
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
                    $vendor = $vendorId !== null ? $this->vendorRepository->findById((int) $vendorId) : null;
                    if ($vendor === null) {
                        $vendor = $this->vendorRepository->create([
                            'name' => $row['vendor_name'],
                            'member_type' => $row['member_type'],
                            'contact_person' => $row['contact_person'] !== '' ? $row['contact_person'] : null,
                            'contact' => $row['phone'],
                            'email' => $row['email'] !== '' ? $row['email'] : null,
                            'contact_method' => $row['email'] !== ''
                                ? VendorContactMethod::Email->value
                                : VendorContactMethod::PhoneOnly->value,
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
                        $reqId = (int) ($eqReq['goza_item_id'] ?? 0);
                        if (in_array($reqId, $weightItemIds, true)) {
                            if (! $replacedWeight) {
                                $updatedEquipmentRequests[] = [
                                    'goza_item_id' => $overrideWeightItemId,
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
                            'goza_item_id' => $overrideWeightItemId,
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

                $application->hygieneProfile()->create([
                    'food_hygiene_type' => $row['food_hygiene_type'],
                    'fire_usage_type' => $row['fire_usage_type'],
                    'heating_equipment_details' => $row['heating_equipment_details'] !== '' ? $row['heating_equipment_details'] : null,
                    'needs_three_side_screen' => $row['booth_category'] === GozaBoothCategory::FoodOnsiteCooking->value,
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
     * @return array<int, GozaItem>
     */
    protected function getActiveWeightRentalItems(): array
    {
        $items = [];
        foreach ($this->gozaMasterRepository->getAllRentalItems() as $item) {
            if ($item->is_active && $item->item_role_enum === GozaItemRole::Weight) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @return array<string, GozaItem>
     */
    protected function mapRentalItemsByRole(): array
    {
        $map = [];
        foreach ($this->gozaMasterRepository->getAllRentalItems() as $item) {
            $role = $item->item_role_enum->value;
            if ($role !== GozaItemRole::Other->value && ! isset($map[$role]) && $item->is_active) {
                $map[$role] = $item;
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
}
