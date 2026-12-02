<?php

namespace App\Models;

use App\Enums\BoothCategory;
use App\Enums\BoothType;
use App\Enums\FacilityType;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\LayoutItemStatus;
use App\Enums\LayoutItemType;
use App\Presenters\LayoutItemPresenter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'layout_map_id',
    'layout_area_id',
    'item_type',
    'code',
    'name',
    'status',
    'category',
    'booth_type',
    'vendor_id',
    'goza_application_id',
    'extinguisher_allocation_id',
    'booth_units',
    'fire_usage_type',
    'is_own_storefront',
    'has_in_store_handwash',
    'location_description',
    'notes',
    'display_order',
])]
class LayoutItem extends Model
{
    use HasFactory;

    protected ?LayoutItemPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): LayoutItemPresenter
    {
        return $this->presenterInstance ??= new LayoutItemPresenter($this);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'item_type' => LayoutItemType::class,
            'status' => LayoutItemStatus::class,
            'goza_application_id' => 'integer',
            'extinguisher_allocation_id' => 'integer',
            'booth_units' => 'decimal:1',
            'is_own_storefront' => 'boolean',
            'has_in_store_handwash' => 'boolean',
            'display_order' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * 配置図面とのリレーション
     */
    public function layoutMap(): BelongsTo
    {
        return $this->belongsTo(LayoutMap::class);
    }

    /**
     * 所属エリアとのリレーション
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(LayoutArea::class, 'layout_area_id');
    }

    /**
     * 出店者マスターとのリレーション（ブースのみ）
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * 白地図上のマッピング配置オブジェクト一覧とのリレーション
     */
    public function placements(): HasMany
    {
        return $this->hasMany(SiteMapPlacement::class, 'layout_item_id');
    }

    /**
     * 使用資機材明細とのリレーション（マスター資機材紐づけ）
     */
    public function equipments(): HasMany
    {
        return $this->hasMany(LayoutItemEquipment::class, 'layout_item_id')->orderBy('id');
    }

    /**
     * 出店ブースかどうかの判定
     */
    public function isBooth(): bool
    {
        return $this->item_type === LayoutItemType::Booth;
    }

    /**
     * 現場設備かどうかの判定
     */
    public function isFacility(): bool
    {
        return $this->item_type === LayoutItemType::Facility;
    }

    /**
     * 出店区分 Enum
     */
    public function boothCategory(): ?BoothCategory
    {
        return $this->category ? BoothCategory::tryFrom($this->category) : null;
    }

    /**
     * ブース形態 Enum (出店・設備共通)
     */
    public function boothType(): ?BoothType
    {
        return $this->booth_type ? BoothType::tryFrom($this->booth_type) : null;
    }

    /**
     * ござ市申込とのリレーション
     */
    public function gozaApplication(): BelongsTo
    {
        return $this->belongsTo(GozaApplication::class, 'goza_application_id');
    }

    /**
     * 消火器配布割当とのリレーション
     */
    public function extinguisherAllocation(): BelongsTo
    {
        return $this->belongsTo(GozaExtinguisherAllocation::class, 'extinguisher_allocation_id');
    }

    /**
     * 火気区分 Enum
     */
    public function fireUsageTypeEnum(): GozaFireUsageType
    {
        return GozaFireUsageType::tryFrom((string) $this->fire_usage_type) ?? GozaFireUsageType::None;
    }

    /**
     * 設備詳細種別 Enum (category カラムから取得)
     */
    public function facilityType(): ?FacilityType
    {
        return $this->category ? FacilityType::tryFrom($this->category) : null;
    }
}
