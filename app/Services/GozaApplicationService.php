<?php

namespace App\Services;

use App\DTOs\Goza\GozaApplicationFilterDTO;
use App\Enums\Goza\GozaApplicationSource;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaItemRole;
use App\Enums\Goza\GozaMemberType;
use App\Enums\Goza\GozaNotificationStatus;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaItem;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Repositories\Contracts\GozaMasterRepositoryInterface;
use App\Repositories\Contracts\VendorRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class GozaApplicationService
{
    public function __construct(
        protected GozaApplicationRepositoryInterface $applicationRepository,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected GozaMasterRepositoryInterface $gozaMasterRepository,
        protected VendorRepositoryInterface $vendorRepository,
        protected GozaFeeCalculatorService $feeCalculator,
    ) {}

    /**
     * 申込一覧画面の表示データを取得
     *
     * @return array<string, mixed>
     */
    public function getIndexViewData(GozaApplicationFilterDTO $filter, bool $includeSensitive = false): array
    {
        $editions = $this->editionRepository->getAllWithCounts();
        $activeEditionId = $filter->festivalEditionId ?? $editions->first()?->id;

        $effectiveFilter = new GozaApplicationFilterDTO(
            festivalEditionId: $activeEditionId,
            source: $filter->source,
            memberType: $filter->memberType,
            boothCategory: $filter->boothCategory,
            status: $filter->status,
            confirmed: $filter->confirmed,
            notificationStatus: $filter->notificationStatus,
            watchlistedOnly: $filter->watchlistedOnly,
            search: $filter->search,
            sort: $filter->sort,
            direction: $filter->direction,
            perPage: $filter->perPage,
        );

        return [
            'applications' => $this->applicationRepository->paginate($effectiveFilter),
            'summaryCounts' => $this->applicationRepository->getSummaryCounts($activeEditionId),
            'filter' => $effectiveFilter,
            'editions' => $editions,
            'vendors' => $this->vendorRepository->getAllForSelect(),
            'rentalItems' => $this->gozaMasterRepository->getAllRentalItems()
                ->filter(static fn (GozaItem $item): bool => $item->is_active && ! $item->isConsumable())
                ->values(),
            'feeMasters' => $this->gozaMasterRepository->getAllFeeMasters(),
            'canViewSensitive' => $includeSensitive,
        ];
    }

    /**
     * 28項目CSV取込画面用の初期データを取得
     *
     * @return array<string, mixed>
     */
    public function getImportViewData(): array
    {
        $rentalItems = $this->gozaMasterRepository->getAllRentalItems()
            ->filter(static fn (GozaItem $item): bool => $item->is_active && ! $item->isConsumable())
            ->values();
        $weightRentalItems = $rentalItems
            ->filter(static fn (GozaItem $item): bool => $item->item_role_enum === GozaItemRole::Weight)
            ->values();

        return [
            'editions' => $this->editionRepository->getAllWithCounts(),
            'vendors' => $this->vendorRepository->getAllForSelect(),
            'rentalItems' => $rentalItems,
            'weightRentalItems' => $weightRentalItems,
        ];
    }

    /**
     * 手動登録（紙/FAX/メール等）で申込・区分明細・貸出備品明細を登録
     *
     * @param  array<string, mixed>  $data
     */
    public function createManualApplication(array $data, bool $canAdjustFee = false): GozaApplication
    {
        return DB::transaction(function () use ($data, $canAdjustFee): GozaApplication {
            $edition = FestivalEdition::findOrFail((int) $data['festival_edition_id']);

            $vendorId = ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null;
            if ($vendorId === null) {
                $vendor = $this->vendorRepository->create([
                    'name' => $data['new_vendor_name'],
                    'member_type' => $data['member_type'],
                    'contact_person' => $data['new_vendor_contact_person'] ?? null,
                    'contact' => $data['new_vendor_contact'] ?? null,
                    'email' => $data['new_vendor_email'] ?? null,
                    'contact_method' => $data['new_vendor_contact_method'] ?? 'email',
                    'address' => $data['new_vendor_address'] ?? null,
                ]);
                $vendorId = $vendor->id;
            }

            $memberType = GozaMemberType::from((string) $data['member_type']);
            $feeAdjustment = $canAdjustFee ? (int) ($data['fee_adjustment'] ?? 0) : 0;
            $adjustmentReason = $canAdjustFee && $feeAdjustment !== 0 ? ($data['adjustment_reason'] ?? null) : null;

            $calc = $this->feeCalculator->calculate(
                $memberType,
                $data['lines'] ?? [],
                $data['equipments'] ?? [],
                $feeAdjustment,
            );

            $needsScreen = (bool) ($data['needs_three_side_screen'] ?? false)
                || collect($calc->lines)->contains('booth_category', GozaBoothCategory::FoodOnsiteCooking->value);

            $application = $this->applicationRepository->create([
                'festival_edition_id' => $edition->id,
                'vendor_id' => $vendorId,
                'application_code' => $this->applicationRepository->generateNextApplicationCode($edition),
                'source' => GozaApplicationSource::Manual->value,
                'external_csv_id' => null,
                'member_type' => $memberType->value,
                'proxy_name' => $data['proxy_name'] ?? null,
                'expected_staff_count' => $data['expected_staff_count'] ?? null,
                'participant_list_submitted' => (bool) ($data['participant_list_submitted'] ?? false),
                'participant_names' => $data['participant_names'] ?? null,
                'recommender_name' => $data['recommender_name'] ?? null,
                'items_summary' => $data['items_summary'] ?? null,
                'item_details' => $data['item_details'] ?? null,
                'agreed_rules' => (bool) ($data['agreed_rules'] ?? false),
                'total_booth_units' => $calc->totalBoothUnits,
                'booth_fee_subtotal' => $calc->boothFeeSubtotal,
                'rental_fee_subtotal' => $calc->rentalFeeSubtotal,
                'fee_adjustment' => $calc->feeAdjustment,
                'adjustment_reason' => $adjustmentReason,
                'total_fee' => $calc->totalFee,
                'status' => GozaApplicationStatus::Received->value,
                'is_confirmed' => (bool) ($data['is_confirmed'] ?? false),
                'notification_status' => GozaNotificationStatus::Pending->value,
                'consultation_memo' => $data['consultation_memo'] ?? null,
                'applied_at' => $data['applied_at'] ?? now(),
            ]);

            $application->hygieneProfile()->create([
                'food_hygiene_type' => $data['food_hygiene_type'],
                'food_manager_name' => $data['food_manager_name'] ?? null,
                'food_manager_phone' => $data['food_manager_phone'] ?? null,
                'cooking_process_notes' => $data['cooking_process_notes'] ?? null,
                'has_in_store_handwash' => (bool) ($data['has_in_store_handwash'] ?? false),
                'food_labeling_confirmed' => (bool) ($data['food_labeling_confirmed'] ?? false),
                'ng_food_checked' => (bool) ($data['ng_food_checked'] ?? false),
                'fire_usage_type' => $data['fire_usage_type'],
                'is_own_storefront' => (bool) ($data['is_own_storefront'] ?? false),
                'heating_equipment_details' => $data['heating_equipment_details'] ?? null,
                'needs_three_side_screen' => $needsScreen,
                'brings_own_screen' => (bool) ($data['brings_own_screen'] ?? false),
            ]);

            foreach ($calc->lines as $line) {
                $application->lines()->create($line);
            }

            foreach ($calc->equipments as $eq) {
                $application->equipments()->create($eq);
            }

            return $application->fresh([
                'festivalEdition',
                'vendor',
                'hygieneProfile',
                'lines',
                'equipments.rentalItem',
            ]);
        });
    }

    /**
     * 申込の補完編集・明細分割・再計算
     *
     * @param  array<string, mixed>  $data
     */
    public function updateApplication(GozaApplication $application, array $data, bool $canAdjustFee = false): GozaApplication
    {
        return DB::transaction(function () use ($application, $data, $canAdjustFee): GozaApplication {
            $memberType = GozaMemberType::from((string) $data['member_type']);

            $feeAdjustment = $canAdjustFee
                ? (int) ($data['fee_adjustment'] ?? 0)
                : (int) $application->fee_adjustment;
            $adjustmentReason = $canAdjustFee
                ? ($feeAdjustment !== 0 ? ($data['adjustment_reason'] ?? null) : null)
                : $application->adjustment_reason;

            $calc = $this->feeCalculator->calculate(
                $memberType,
                $data['lines'] ?? [],
                $data['equipments'] ?? [],
                $feeAdjustment,
            );

            $needsScreen = (bool) ($data['needs_three_side_screen'] ?? false)
                || collect($calc->lines)->contains('booth_category', GozaBoothCategory::FoodOnsiteCooking->value);

            $updated = $this->applicationRepository->update($application, [
                'festival_edition_id' => (int) $data['festival_edition_id'],
                'vendor_id' => ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : $application->vendor_id,
                'member_type' => $memberType->value,
                'proxy_name' => $data['proxy_name'] ?? null,
                'expected_staff_count' => $data['expected_staff_count'] ?? null,
                'participant_list_submitted' => (bool) ($data['participant_list_submitted'] ?? false),
                'participant_names' => $data['participant_names'] ?? null,
                'recommender_name' => $data['recommender_name'] ?? null,
                'items_summary' => $data['items_summary'] ?? null,
                'item_details' => $data['item_details'] ?? null,
                'agreed_rules' => (bool) ($data['agreed_rules'] ?? false),
                'total_booth_units' => $calc->totalBoothUnits,
                'booth_fee_subtotal' => $calc->boothFeeSubtotal,
                'rental_fee_subtotal' => $calc->rentalFeeSubtotal,
                'fee_adjustment' => $calc->feeAdjustment,
                'adjustment_reason' => $adjustmentReason,
                'total_fee' => $calc->totalFee,
                'is_confirmed' => (bool) ($data['is_confirmed'] ?? false),
                'consultation_memo' => $data['consultation_memo'] ?? null,
            ]);

            $application->hygieneProfile()->updateOrCreate(
                ['goza_application_id' => $application->id],
                [
                    'food_hygiene_type' => $data['food_hygiene_type'],
                    'food_manager_name' => $data['food_manager_name'] ?? null,
                    'food_manager_phone' => $data['food_manager_phone'] ?? null,
                    'cooking_process_notes' => $data['cooking_process_notes'] ?? null,
                    'has_in_store_handwash' => (bool) ($data['has_in_store_handwash'] ?? false),
                    'food_labeling_confirmed' => (bool) ($data['food_labeling_confirmed'] ?? false),
                    'ng_food_checked' => (bool) ($data['ng_food_checked'] ?? false),
                    'fire_usage_type' => $data['fire_usage_type'],
                    'is_own_storefront' => (bool) ($data['is_own_storefront'] ?? false),
                    'heating_equipment_details' => $data['heating_equipment_details'] ?? null,
                    'needs_three_side_screen' => $needsScreen,
                    'brings_own_screen' => (bool) ($data['brings_own_screen'] ?? false),
                ]
            );

            $application->lines()->delete();
            foreach ($calc->lines as $line) {
                $application->lines()->create($line);
            }

            $application->equipments()->delete();
            foreach ($calc->equipments as $eq) {
                $application->equipments()->create($eq);
            }

            return $updated->fresh([
                'festivalEdition',
                'vendor.evaluations.festivalEdition',
                'vendor.relations.relatedVendor',
                'hygieneProfile',
                'lines',
                'equipments.rentalItem',
            ]);
        });
    }

    /**
     * 審査ランク・当落ステータス・結果通知状態の更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateReview(GozaApplication $application, array $data): GozaApplication
    {
        $newNotificationStatus = (string) $data['notification_status'];

        return $this->applicationRepository->update($application, [
            'priority_rank' => $data['priority_rank'] ?? null,
            'status' => $data['status'],
            'is_confirmed' => (bool) ($data['is_confirmed'] ?? false),
            'notification_status' => $newNotificationStatus,
            'notified_at' => $this->resolveNotifiedAt($application, $newNotificationStatus),
            'consultation_memo' => $data['consultation_memo'] ?? $application->consultation_memo,
        ]);
    }

    /**
     * 複数申込の審査・通知・確認状況・優先ランクを一括更新
     *
     * @param  array<int, int|string>  $applicationIds
     * @param  array<string, mixed>  $data
     */
    public function bulkUpdateReview(array $applicationIds, array $data): int
    {
        $ids = array_values(array_unique(array_map('intval', $applicationIds)));
        if ($ids === []) {
            return 0;
        }

        return DB::transaction(function () use ($ids, $data): int {
            $applications = GozaApplication::query()->whereIn('id', $ids)->get();
            $updatedCount = 0;

            foreach ($applications as $application) {
                $updates = [];

                if (! empty($data['apply_status'])) {
                    $updates['status'] = (string) $data['status'];
                }

                if (! empty($data['apply_notification_status'])) {
                    $newNotificationStatus = (string) $data['notification_status'];
                    $updates['notification_status'] = $newNotificationStatus;
                    $updates['notified_at'] = $this->resolveNotifiedAt($application, $newNotificationStatus);
                }

                if (! empty($data['apply_is_confirmed'])) {
                    $updates['is_confirmed'] = (bool) ($data['is_confirmed'] ?? false);
                }

                if (! empty($data['apply_priority_rank'])) {
                    $updates['priority_rank'] = $data['priority_rank'] ?? null;
                }

                if ($updates !== []) {
                    $application->update($updates);
                    $updatedCount++;
                }
            }

            return $updatedCount;
        });
    }

    public function deleteApplication(GozaApplication $application): bool
    {
        return $this->applicationRepository->delete($application);
    }

    protected function resolveNotifiedAt(GozaApplication $application, string $newNotificationStatus): ?CarbonInterface
    {
        if ($newNotificationStatus !== GozaNotificationStatus::Pending->value && $application->notified_at === null) {
            return now();
        }

        if ($newNotificationStatus === GozaNotificationStatus::Pending->value) {
            return null;
        }

        return $application->notified_at;
    }
}
