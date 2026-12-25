<?php

namespace App\Repositories\Eloquent;

use App\Enums\BoothFacilityCategory;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\SiteMapType;
use App\Models\BoothFacilityMaster;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayItemSale;
use App\Models\GozaItem;
use App\Repositories\Contracts\GozaDayCheckinRepositoryInterface;
use Illuminate\Support\Collection;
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
                'hygieneProfile',
                'lines',
                'equipments.rentalItem',
                'dayCheckin',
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
    public function getActiveConsumableItems(): Collection
    {
        return GozaItem::query()
            ->active()
            ->consumable()
            ->ordered()
            ->get();
    }

    #[Override]
    public function getItemSalesForEdition(int $editionId): Collection
    {
        return GozaDayItemSale::query()
            ->where('festival_edition_id', $editionId)
            ->with(['application.vendor', 'rentalItem'])
            ->orderBy('sale_day')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function upsertCheckinForApplication(int $applicationId, array $attributes): GozaDayCheckin
    {
        return GozaDayCheckin::updateOrCreate(
            ['goza_application_id' => $applicationId],
            $attributes
        );
    }

    #[Override]
    public function getConsumableItemsByIds(array $itemIds): Collection
    {
        if ($itemIds === []) {
            return new Collection;
        }

        return GozaItem::query()
            ->whereIn('id', $itemIds)
            ->consumable()
            ->get()
            ->keyBy('id');
    }

    #[Override]
    public function replaceItemSalesForEdition(int $editionId, array $preparedRows): void
    {
        $existingSales = GozaDayItemSale::query()
            ->where('festival_edition_id', $editionId)
            ->get()
            ->keyBy('id');

        $keptIds = [];

        foreach ($preparedRows as $row) {
            /** @var GozaDayItemSale|null $existing */
            $existing = $row['id'] !== null ? $existingSales->get($row['id']) : null;

            $attributes = [
                'sale_day' => $row['sale_day'],
                'goza_application_id' => $row['goza_application_id'],
                'goza_item_id' => $row['goza_item_id'],
                'quantity' => $row['quantity'],
                'unit_price' => $row['unit_price'],
                'subtotal_amount' => $row['subtotal_amount'],
                'notes' => $row['notes'],
            ];

            if ($existing !== null) {
                $existing->update($attributes);
                $keptIds[] = $existing->id;
            } else {
                $created = GozaDayItemSale::create(array_merge($attributes, [
                    'festival_edition_id' => $editionId,
                ]));
                $keptIds[] = $created->id;
            }
        }

        $deleteQuery = GozaDayItemSale::query()->where('festival_edition_id', $editionId);
        if ($keptIds !== []) {
            $deleteQuery->whereNotIn('id', $keptIds);
        }
        $deleteQuery->delete();
    }
}
