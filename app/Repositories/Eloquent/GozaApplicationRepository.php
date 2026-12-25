<?php

namespace App\Repositories\Eloquent;

use App\DTOs\Goza\GozaApplicationFilterDTO;
use App\DTOs\Goza\GozaRosterFilterDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaNotificationStatus;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Support\TableQueryOptions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Override;

class GozaApplicationRepository implements GozaApplicationRepositoryInterface
{
    #[Override]
    public function paginate(GozaApplicationFilterDTO $filter): LengthAwarePaginator
    {
        return $this->buildFilteredQuery($filter)
            ->paginate($filter->perPage)
            ->withQueryString();
    }

    #[Override]
    public function getForEdition(int $editionId): Collection
    {
        return GozaApplication::query()
            ->where('festival_edition_id', $editionId)
            ->with(['vendor'])
            ->orderBy('application_code')
            ->get();
    }

    #[Override]
    public function getForPdfExport(GozaApplicationFilterDTO $filter): Collection
    {
        return $this->buildFilteredQuery($filter)->get();
    }

    #[Override]
    public function getForRoster(GozaRosterFilterDTO $filter, bool $includeSensitive = false): Collection
    {
        $gozaCategories = BoothFacilityCategory::gozaValues();

        return GozaApplication::query()
            ->with([
                'festivalEdition',
                'vendor.evaluations.festivalEdition',
                'vendor.relations.relatedVendor',
                'hygieneProfile',
                'lines',
                'equipments.rentalItem',
            ])
            ->when($filter->festivalEditionId !== null, fn (Builder $q) => $q->where('festival_edition_id', $filter->festivalEditionId))
            ->when($filter->status !== GozaRosterFilterDTO::STATUS_ALL, fn (Builder $q) => $q->where('status', $filter->status))
            ->when($filter->memberType !== null, fn (Builder $q) => $q->where('member_type', $filter->memberType))
            ->when($filter->search !== null && $filter->search !== '', function (Builder $q) use ($filter, $includeSensitive, $gozaCategories): void {
                $kw = '%'.$filter->search.'%';
                $q->where(function (Builder $sub) use ($kw, $includeSensitive, $gozaCategories): void {
                    $sub->where('application_code', 'like', $kw)
                        ->orWhereHas('vendor', function (Builder $vq) use ($kw, $includeSensitive): void {
                            $vq->where('name', 'like', $kw)
                                ->orWhere('name_kana', 'like', $kw);

                            if ($includeSensitive) {
                                $vq->orWhere('contact_person', 'like', $kw)
                                    ->orWhere('contact', 'like', $kw);
                            }
                        })
                        ->orWhereExists(function (QueryBuilder $eq) use ($kw, $gozaCategories): void {
                            $eq->select(DB::raw(1))
                                ->from('booth_facility_masters')
                                ->whereColumn('booth_facility_masters.vendor_id', 'goza_applications.vendor_id')
                                ->whereColumn('booth_facility_masters.festival_edition_id', 'goza_applications.festival_edition_id')
                                ->whereIn('booth_facility_masters.category', $gozaCategories)
                                ->where('booth_facility_masters.name', 'like', $kw);
                        });
                });
            })
            ->orderBy('application_code')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Builder<GozaApplication>
     */
    protected function buildFilteredQuery(GozaApplicationFilterDTO $filter): Builder
    {
        $query = GozaApplication::query()
            ->with([
                'festivalEdition',
                'vendor.evaluations.festivalEdition',
                'vendor.relations.relatedVendor',
                'hygieneProfile',
                'lines',
                'equipments.rentalItem',
            ])
            ->when($filter->festivalEditionId, fn (Builder $q) => $q->where('festival_edition_id', $filter->festivalEditionId))
            ->when($filter->source, fn (Builder $q) => $q->where('source', $filter->source))
            ->when($filter->memberType, fn (Builder $q) => $q->where('member_type', $filter->memberType))
            ->when($filter->status, fn (Builder $q) => $q->where('status', $filter->status))
            ->when($filter->notificationStatus, fn (Builder $q) => $q->where('notification_status', $filter->notificationStatus))
            ->when($filter->confirmed === '1', fn (Builder $q) => $q->where('is_confirmed', true))
            ->when($filter->confirmed === '0', fn (Builder $q) => $q->where('is_confirmed', false))
            ->when($filter->boothCategory, fn (Builder $q) => $q->whereHas('lines', fn (Builder $lq) => $lq->where('booth_category', $filter->boothCategory)))
            ->when($filter->watchlistedOnly, fn (Builder $q) => $q->whereHas('vendor', fn (Builder $vq) => $vq->where('is_watchlisted', true)))
            ->when($filter->search, function (Builder $q) use ($filter): void {
                $kw = '%'.$filter->search.'%';
                $q->where(function (Builder $sub) use ($kw): void {
                    $sub->where('application_code', 'like', $kw)
                        ->orWhere('external_csv_id', 'like', $kw)
                        ->orWhere('items_summary', 'like', $kw)
                        ->orWhereHas('vendor', function (Builder $vq) use ($kw): void {
                            $vq->where('name', 'like', $kw)
                                ->orWhere('name_kana', 'like', $kw)
                                ->orWhere('contact_person', 'like', $kw)
                                ->orWhere('contact', 'like', $kw);
                        });
                });
            });

        $resolved = TableQueryOptions::resolveSort(
            $filter->sort,
            $filter->direction,
            ['id', 'application_code', 'applied_at', 'priority_rank', 'total_fee', 'status'],
            'id',
            'desc',
        );

        return $query->orderBy($resolved['sort'], $resolved['direction'])
            ->orderByDesc('id');
    }

    #[Override]
    public function getSummaryCounts(?int $festivalEditionId = null): array
    {
        $base = GozaApplication::query()
            ->when($festivalEditionId, fn (Builder $q) => $q->where('festival_edition_id', $festivalEditionId));

        $statusCounts = (clone $base)
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        $unconfirmedCount = (clone $base)
            ->where('is_confirmed', false)
            ->whereNotIn('status', [GozaApplicationStatus::TestExcluded->value, GozaApplicationStatus::Cancelled->value])
            ->count();

        $pendingNotificationCount = (clone $base)
            ->where('notification_status', GozaNotificationStatus::Pending->value)
            ->whereIn('status', [
                GozaApplicationStatus::Approved->value,
                GozaApplicationStatus::Waitlisted->value,
                GozaApplicationStatus::Rejected->value,
            ])
            ->count();

        return [
            'total' => (int) $statusCounts->sum(),
            'approved' => (int) ($statusCounts[GozaApplicationStatus::Approved->value] ?? 0),
            'reviewing' => (int) ($statusCounts[GozaApplicationStatus::Reviewing->value] ?? 0),
            'received' => (int) ($statusCounts[GozaApplicationStatus::Received->value] ?? 0),
            'waitlisted' => (int) ($statusCounts[GozaApplicationStatus::Waitlisted->value] ?? 0),
            'rejected' => (int) ($statusCounts[GozaApplicationStatus::Rejected->value] ?? 0),
            'unconfirmed' => $unconfirmedCount,
            'pending_notification' => $pendingNotificationCount,
        ];
    }

    #[Override]
    public function getOperationsCardCounts(int $festivalEditionId): array
    {
        $counts = GozaApplication::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        $unconfirmed = GozaApplication::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->where('is_confirmed', false)
            ->whereNotIn('status', [GozaApplicationStatus::TestExcluded->value, GozaApplicationStatus::Cancelled->value])
            ->count();

        $pendingNotification = GozaApplication::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->where('notification_status', GozaNotificationStatus::Pending->value)
            ->whereIn('status', [
                GozaApplicationStatus::Approved->value,
                GozaApplicationStatus::Waitlisted->value,
                GozaApplicationStatus::Rejected->value,
            ])
            ->count();

        return [
            'total' => (int) $counts->sum(),
            'approved' => (int) ($counts->get(GozaApplicationStatus::Approved->value) ?? 0),
            'pending_review' => (int) ($counts->get(GozaApplicationStatus::Received->value) ?? 0)
                + (int) ($counts->get(GozaApplicationStatus::Reviewing->value) ?? 0),
            'unconfirmed' => $unconfirmed,
            'pending_notification' => $pendingNotification,
        ];
    }

    #[Override]
    public function findById(int $id): ?GozaApplication
    {
        return GozaApplication::with([
            'festivalEdition',
            'vendor.evaluations.festivalEdition',
            'vendor.relations.relatedVendor',
            'lines',
            'equipments.rentalItem',
        ])->find($id);
    }

    #[Override]
    public function findExistingExternalCsvIds(int $festivalEditionId): array
    {
        return GozaApplication::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->whereNotNull('external_csv_id')
            ->pluck('external_csv_id')
            ->map(static fn (mixed $v): string => (string) $v)
            ->all();
    }

    #[Override]
    public function generateNextApplicationCode(FestivalEdition $edition): string
    {
        $prefix = "GZ-{$edition->year}-";
        $existingMax = GozaApplication::query()
            ->where('festival_edition_id', $edition->id)
            ->where('application_code', 'like', "{$prefix}%")
            ->pluck('application_code')
            ->map(static function (string $code) use ($prefix): int {
                $numPart = substr($code, strlen($prefix));

                return ctype_digit($numPart) ? (int) $numPart : 0;
            })
            ->max() ?? 0;

        $nextNumber = $existingMax + 1;

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    #[Override]
    public function create(array $data): GozaApplication
    {
        return GozaApplication::create($data);
    }

    #[Override]
    public function update(GozaApplication $application, array $data): GozaApplication
    {
        $application->update($data);

        return $application->fresh([
            'festivalEdition',
            'vendor.evaluations.festivalEdition',
            'vendor.relations.relatedVendor',
            'lines',
            'equipments.rentalItem',
        ]);
    }

    #[Override]
    public function delete(GozaApplication $application): bool
    {
        return (bool) $application->delete();
    }

    #[Override]
    public function searchQuick(string $keyword, ?int $festivalEditionId = null, int $limit = 5): Collection
    {
        $kw = '%'.trim($keyword).'%';

        return GozaApplication::query()
            ->with(['vendor', 'festivalEdition'])
            ->when($festivalEditionId, fn (Builder $q) => $q->where('festival_edition_id', $festivalEditionId))
            ->where(function (Builder $sub) use ($kw): void {
                $sub->where('application_code', 'like', $kw)
                    ->orWhere('external_csv_id', 'like', $kw)
                    ->orWhere('items_summary', 'like', $kw)
                    ->orWhereHas('vendor', function (Builder $vq) use ($kw): void {
                        $vq->where('name', 'like', $kw)
                            ->orWhere('name_kana', 'like', $kw);
                    });
            })
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
