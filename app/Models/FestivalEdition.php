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
        return $this->hasMany(Timetable::class, 'festival_edition_id')->orderBy('target_date');
    }

    public function gozaApplications(): HasMany
    {
        return $this->hasMany(GozaApplication::class, 'festival_edition_id');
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

    public function scopeOrderedDesc(Builder $query): Builder
    {
        return $query->orderByDesc('year')->orderByDesc('id');
    }
}
