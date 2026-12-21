<?php

namespace App\Repositories\Eloquent;

use App\Enums\BoothFacilityCategory;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\SiteMapType;
use App\Models\BoothFacilityMaster;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayItemSale;
use App\Models\GozaRentalItem;
use App\Repositories\Contracts\GozaDayCheckinRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Override;

class GozaDayCheckinRepository implements GozaDayCheckinRepositoryInterface
{
    #[Override]
    public function getApprovedApplicationsForEdition(int $editionId): Collection
    {
        return GozaApplication::query()
            ->where('festival_edition_id', $editionId)
            ->where('status', GozaApplicationStatus::Approved->value)
            ->with([
                'vendor',
                'lines',
                'equipments.rentalItem',
                'dayCheckins.timetable',
            ])
            ->orderBy('application_code')
            ->get();
    }

    #[Override]
    public function getBoothMastersByVendorForDay(int $editionId, ?int $dayNumber): Collection
    {
        return BoothFacilityMaster::query()
            ->where('festival_edition_id', $editionId)
            ->forParticipationDayNumber($dayNumber)
            ->whereIn('category', BoothFacilityCategory::gozaValues())
            ->whereNotNull('vendor_id')
            ->with([
                'area',
                'siteMapPlacements' => static function ($pq) use ($editionId): void {
                    $pq->whereHas('siteMap', static function ($sq) use ($editionId): void {
                        $sq->where('festival_edition_id', $editionId)
                            ->where('map_type', SiteMapType::BoothFacility->value);
                    })->orderBy('site_map_id')->orderBy('id');
                },
            ])
            ->orderBy('id')
            ->get()
            ->groupBy('vendor_id');
    }

    #[Override]
    public function getAllGozaVendorIdsInEdition(int $editionId): array
    {
        return BoothFacilityMaster::query()
            ->where('festival_edition_id', $editionId)
            ->whereIn('category', BoothFacilityCategory::gozaValues())
            ->whereNotNull('vendor_id')
            ->distinct()
            ->pluck('vendor_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    #[Override]
    public function getActiveConsumableItems(): Collection
    {
        return GozaRentalItem::query()
            ->active()
            ->consumable()
            ->ordered()
            ->get();
    }

    #[Override]
    public function getItemSalesForTimetable(int $timetableId): Collection
    {
        return GozaDayItemSale::query()
            ->where('timetable_id', $timetableId)
            ->with(['application.vendor', 'rentalItem'])
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function getCheckinsByApplicationIdsForOtherDays(array $applicationIds, int $excludeTimetableId): Collection
    {
        if ($applicationIds === []) {
            return new Collection;
        }

        return GozaDayCheckin::query()
            ->whereIn('goza_application_id', $applicationIds)
            ->where('timetable_id', '!=', $excludeTimetableId)
            ->get();
    }

    #[Override]
    public function upsertCheckinForTimetable(int $timetableId, int $applicationId, array $attributes): GozaDayCheckin
    {
        return GozaDayCheckin::updateOrCreate(
            [
                'goza_application_id' => $applicationId,
                'timetable_id' => $timetableId,
            ],
            $attributes
        );
    }

    #[Override]
    public function syncItemSalesForTimetable(int $timetableId, array $salesPayloads): void
    {
        $existingSales = GozaDayItemSale::query()
            ->where('timetable_id', $timetableId)
            ->get()
            ->keyBy('id');

        $itemIds = collect($salesPayloads)
            ->pluck('goza_rental_item_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $consumableItemsById = $itemIds !== []
            ? GozaRentalItem::query()
                ->whereIn('id', $itemIds)
                ->consumable()
                ->get()
                ->keyBy('id')
            : new Collection;

        $keptIds = [];

        foreach ($salesPayloads as $payload) {
            $itemId = (int) $payload['goza_rental_item_id'];
            /** @var GozaRentalItem|null $item */
            $item = $consumableItemsById->get($itemId);

            if ($item === null) {
                throw ValidationException::withMessages([
                    'item_sales' => ['当日追加販売の品目には「当日販売消耗品」マスターのみ指定できます。'],
                ]);
            }

            $qty = max(1, (int) $payload['quantity']);
            $rawAppId = $payload['goza_application_id'] ?? null;
            $appId = $rawAppId !== null && $rawAppId !== '' ? (int) $rawAppId : null;
            $rawNotes = $payload['notes'] ?? null;
            $notes = $rawNotes !== null && trim((string) $rawNotes) !== '' ? trim((string) $rawNotes) : null;
            $saleId = isset($payload['id']) && $payload['id'] !== '' ? (int) $payload['id'] : null;

            /** @var GozaDayItemSale|null $existing */
            $existing = $saleId !== null ? $existingSales->get($saleId) : null;

            if ($existing !== null) {
                $unitPrice = (int) $existing->goza_rental_item_id === $itemId
                    ? (int) $existing->unit_price
                    : (int) $item->unit_price;

                $existing->update([
                    'goza_application_id' => $appId,
                    'goza_rental_item_id' => $itemId,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal_amount' => $qty * $unitPrice,
                    'notes' => $notes,
                ]);
                $keptIds[] = $existing->id;
            } else {
                $unitPrice = (int) $item->unit_price;
                $created = GozaDayItemSale::create([
                    'timetable_id' => $timetableId,
                    'goza_application_id' => $appId,
                    'goza_rental_item_id' => $itemId,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal_amount' => $qty * $unitPrice,
                    'notes' => $notes,
                ]);
                $keptIds[] = $created->id;
            }
        }

        $deleteQuery = GozaDayItemSale::query()->where('timetable_id', $timetableId);
        if ($keptIds !== []) {
            $deleteQuery->whereNotIn('id', $keptIds);
        }
        $deleteQuery->delete();
    }
}
