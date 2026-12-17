<?php

namespace App\Models;

use App\Enums\Goza\GozaApplicationSource;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\Goza\GozaMemberType;
use App\Enums\Goza\GozaNotificationStatus;
use App\Presenters\GozaApplicationPresenter;
use Database\Factories\GozaApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable([
    'festival_edition_id',
    'vendor_id',
    'application_code',
    'source',
    'external_csv_id',
    'member_type',
    'proxy_name',
    'expected_staff_count',
    'participant_list_submitted',
    'participant_names',
    'recommender_name',
    'items_summary',
    'item_details',
    'food_hygiene_type',
    'food_manager_name',
    'food_manager_phone',
    'cooking_process_notes',
    'has_in_store_handwash',
    'food_labeling_confirmed',
    'ng_food_checked',
    'fire_usage_type',
    'is_own_storefront',
    'heating_equipment_details',
    'needs_three_side_screen',
    'brings_own_screen',
    'agreed_rules',
    'total_booth_units',
    'booth_fee_subtotal',
    'rental_fee_subtotal',
    'fee_adjustment',
    'adjustment_reason',
    'total_fee',
    'priority_rank',
    'status',
    'is_confirmed',
    'notification_status',
    'notified_at',
    'consultation_memo',
    'applied_at',
])]
class GozaApplication extends Model
{
    /** @use HasFactory<GozaApplicationFactory> */
    use HasFactory;

    protected ?GozaApplicationPresenter $presenterInstance = null;

    public function presenter(): GozaApplicationPresenter
    {
        return $this->presenterInstance ??= new GozaApplicationPresenter($this);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'vendor_id' => 'integer',
            'expected_staff_count' => 'integer',
            'participant_list_submitted' => 'boolean',
            'has_in_store_handwash' => 'boolean',
            'food_labeling_confirmed' => 'boolean',
            'ng_food_checked' => 'boolean',
            'is_own_storefront' => 'boolean',
            'needs_three_side_screen' => 'boolean',
            'brings_own_screen' => 'boolean',
            'agreed_rules' => 'boolean',
            'total_booth_units' => 'decimal:1',
            'booth_fee_subtotal' => 'integer',
            'rental_fee_subtotal' => 'integer',
            'fee_adjustment' => 'integer',
            'total_fee' => 'integer',
            'priority_rank' => 'integer',
            'is_confirmed' => 'boolean',
            'notified_at' => 'datetime',
            'applied_at' => 'datetime',
        ];
    }

    public function getSourceEnumAttribute(): GozaApplicationSource
    {
        return GozaApplicationSource::tryFrom((string) $this->source) ?? GozaApplicationSource::Manual;
    }

    public function getMemberTypeEnumAttribute(): GozaMemberType
    {
        return GozaMemberType::tryFrom((string) $this->member_type) ?? GozaMemberType::General;
    }

    public function getStatusEnumAttribute(): GozaApplicationStatus
    {
        return GozaApplicationStatus::tryFrom((string) $this->status) ?? GozaApplicationStatus::Received;
    }

    public function getNotificationStatusEnumAttribute(): GozaNotificationStatus
    {
        return GozaNotificationStatus::tryFrom((string) $this->notification_status) ?? GozaNotificationStatus::Pending;
    }

    public function getFoodHygieneTypeEnumAttribute(): GozaFoodHygieneType
    {
        return GozaFoodHygieneType::tryFrom((string) $this->food_hygiene_type) ?? GozaFoodHygieneType::None;
    }

    public function getFireUsageTypeEnumAttribute(): GozaFireUsageType
    {
        return GozaFireUsageType::tryFrom((string) $this->fire_usage_type) ?? GozaFireUsageType::None;
    }

    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(GozaApplicationLine::class, 'goza_application_id')->orderBy('id');
    }

    public function equipments(): HasMany
    {
        return $this->hasMany(GozaApplicationEquipment::class, 'goza_application_id')->orderBy('id');
    }

    public function boothAssignments(): HasMany
    {
        return $this->hasMany(GozaBoothAssignment::class, 'goza_application_id')->orderBy('id');
    }

    public function boothFacilityMasters(): HasManyThrough
    {
        return $this->hasManyThrough(
            BoothFacilityMaster::class,
            GozaBoothAssignment::class,
            'goza_application_id',
            'id',
            'id',
            'booth_facility_master_id'
        )->orderBy('booth_facility_masters.id');
    }

    public function dayCheckins(): HasMany
    {
        return $this->hasMany(GozaDayCheckin::class, 'goza_application_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(GozaIncident::class, 'goza_application_id')->orderByDesc('occurred_at');
    }
}
