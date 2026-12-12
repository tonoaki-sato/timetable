<?php

namespace App\Models;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Presenters\BoothFacilityMasterPresenter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * ブース・設備マスターモデル（主: 運行日ごとの出店ブース・現場設備コア台帳）
 *
 * @property int $id
 * @property int $timetable_id
 * @property int|null $area_id
 * @property string $code
 * @property string|null $name
 * @property BoothFacilityCategory|null $category
 * @property string|null $booth_type
 * @property int|null $vendor_id
 * @property string|null $location_description
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'timetable_id',
    'area_id',
    'code',
    'name',
    'category',
    'booth_type',
    'vendor_id',
    'location_description',
    'notes',
])]
class BoothFacilityMaster extends Model
{
    use HasFactory;

    protected ?BoothFacilityMasterPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): BoothFacilityMasterPresenter
    {
        return $this->presenterInstance ??= new BoothFacilityMasterPresenter($this);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'timetable_id' => 'integer',
            'area_id' => 'integer',
            'category' => BoothFacilityCategory::class,
            'vendor_id' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * 所属する運行日程とのリレーション
     *
     * @return BelongsTo<Timetable, $this>
     */
    public function timetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class);
    }

    /**
     * 所属するエリアマスターとのリレーション
     *
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    /**
     * 出店者マスターとのリレーション
     *
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * 使用資機材明細とのリレーション
     *
     * @return HasMany<BoothFacilityMasterEquipment, $this>
     */
    public function equipments(): HasMany
    {
        return $this->hasMany(BoothFacilityMasterEquipment::class, 'booth_facility_master_id')->orderBy('id');
    }

    /**
     * 会場図面上の配置レコード一覧（白地図ごとに最大1件）
     *
     * @return HasMany<SiteMapPlacement, $this>
     */
    public function siteMapPlacements(): HasMany
    {
        return $this->hasMany(SiteMapPlacement::class, 'booth_facility_master_id');
    }

    /**
     * ござ市コマ割当（従: 最大1申込）
     *
     * @return HasOne<GozaBoothAssignment, $this>
     */
    public function gozaBoothAssignment(): HasOne
    {
        return $this->hasOne(GozaBoothAssignment::class, 'booth_facility_master_id');
    }

    /**
     * 紐づくござ市申込を取得（委譲参照ヘルパー）
     */
    public function gozaApplication(): ?GozaApplication
    {
        return $this->gozaBoothAssignment?->gozaApplication;
    }

    /**
     * 統合区分 Enum を取得
     */
    public function categoryEnum(): ?BoothFacilityCategory
    {
        if ($this->category instanceof BoothFacilityCategory) {
            return $this->category;
        }

        return $this->category ? BoothFacilityCategory::tryFrom((string) $this->category) : null;
    }

    /**
     * 設置形態 Enum を取得
     */
    public function boothTypeEnum(): ?BoothType
    {
        return $this->booth_type ? BoothType::tryFrom((string) $this->booth_type) : null;
    }

    /**
     * 出店ブースか判定
     */
    public function isBooth(): bool
    {
        return $this->categoryEnum()?->isBooth() ?? true;
    }

    /**
     * 現場設備か判定
     */
    public function isFacility(): bool
    {
        return $this->categoryEnum()?->isFacility() ?? false;
    }
}
