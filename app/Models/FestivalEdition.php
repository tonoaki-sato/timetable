<?php

namespace App\Models;

use App\Enums\Goza\FestivalEditionStatus;
use App\Presenters\FestivalEditionPresenter;
use Database\Factories\FestivalEditionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'year',
    'edition_number',
    'name',
    'status',
    'notes',
])]
class FestivalEdition extends Model
{
    /** @use HasFactory<FestivalEditionFactory> */
    use HasFactory;

    protected ?FestivalEditionPresenter $presenterInstance = null;

    public function presenter(): FestivalEditionPresenter
    {
        return $this->presenterInstance ??= new FestivalEditionPresenter($this);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'edition_number' => 'integer',
        ];
    }

    public function getStatusEnumAttribute(): FestivalEditionStatus
    {
        return FestivalEditionStatus::tryFrom((string) $this->status) ?? FestivalEditionStatus::Planning;
    }

    public function timetables(): HasMany
    {
        return $this->hasMany(Timetable::class, 'festival_edition_id')->orderBy('target_date')->orderBy('id');
    }

    /**
     * @return HasMany<BoothFacilityMaster, $this>
     */
    public function boothFacilityMasters(): HasMany
    {
        return $this->hasMany(BoothFacilityMaster::class, 'festival_edition_id')->orderBy('id');
    }

    /**
     * 指定運行日程がこの開催回次の何日目（1始まり）に該当するか解決
     */
    public function resolveDayNumberForTimetable(Timetable $timetable): ?int
    {
        if ((int) $timetable->festival_edition_id !== (int) $this->id) {
            return null;
        }

        $orderedIds = $this->relationLoaded('timetables')
            ? $this->timetables
                ->sortBy(static fn (Timetable $t): array => [$t->target_date?->format('Y-m-d') ?? '9999-12-31', (int) $t->id])
                ->pluck('id')
                ->values()
                ->all()
            : $this->timetables()
                ->orderBy('target_date')
                ->orderBy('id')
                ->pluck('id')
                ->all();

        $index = array_search((int) $timetable->id, array_map('intval', $orderedIds), true);

        return $index === false ? null : ($index + 1);
    }

    public function gozaApplications(): HasMany
    {
        return $this->hasMany(GozaApplication::class, 'festival_edition_id');
    }

    public function gozaDayItemSales(): HasMany
    {
        return $this->hasMany(GozaDayItemSale::class, 'festival_edition_id');
    }

    public function gozaIncidents(): HasMany
    {
        return $this->hasMany(GozaIncident::class, 'festival_edition_id');
    }

    public function vendorEvaluations(): HasMany
    {
        return $this->hasMany(VendorEvaluation::class, 'festival_edition_id');
    }

    public function visitorMaps(): HasMany
    {
        return $this->hasMany(VisitorMap::class, 'festival_edition_id');
    }

    public function logisticsOperations(): HasMany
    {
        return $this->hasMany(LogisticsOperation::class, 'festival_edition_id')->ordered();
    }

    public function rentalOrder(): HasOne
    {
        return $this->hasOne(RentalOrder::class, 'festival_edition_id');
    }

    public function editionEquipments(): HasMany
    {
        return $this->hasMany(FestivalEditionEquipment::class, 'festival_edition_id');
    }

    public function siteMaps(): HasMany
    {
        return $this->hasMany(SiteMap::class, 'festival_edition_id');
    }

    /**
     * 開催回次別担当班体制一覧とのリレーション
     *
     * @return HasMany<EditionSection, $this>
     */
    public function editionSections(): HasMany
    {
        return $this->hasMany(EditionSection::class, 'festival_edition_id');
    }

    /**
     * 開催回次に関連するスタッフ当日受付記録一覧とのリレーション
     *
     * @return HasMany<StaffDayCheckin, $this>
     */
    public function staffDayCheckins(): HasMany
    {
        return $this->hasMany(StaffDayCheckin::class, 'festival_edition_id');
    }

    /**
     * 開催回次に関連する班長応援・機材申請一覧とのリレーション
     *
     * @return HasMany<SectionRequest, $this>
     */
    public function sectionRequests(): HasMany
    {
        return $this->hasMany(SectionRequest::class, 'festival_edition_id');
    }

    /**
     * 開催回次に関連する本部一時応援派遣一覧とのリレーション
     *
     * @return HasMany<SectionDispatch, $this>
     */
    public function sectionDispatches(): HasMany
    {
        return $this->hasMany(SectionDispatch::class, 'festival_edition_id');
    }

    public function scopeOrderedDesc(Builder $query): Builder
    {
        return $query->orderByDesc('year')->orderByDesc('id');
    }
}
