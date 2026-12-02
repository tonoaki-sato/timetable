<?php

namespace App\Models;

use App\Enums\EquipmentCategory;
use App\Enums\EquipmentCheckoutRule;
use App\Enums\EquipmentType;
use App\Presenters\EquipmentPresenter;
use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'code',
    'name',
    'specification',
    'category',
    'type',
    'checkout_rule',
    'unit',
    'storage_location_id',
    'description',
    'display_order',
    'created_by',
])]
class Equipment extends Model
{
    /** @use HasFactory<EquipmentFactory> */
    use HasFactory;

    public const string CODE_SAFETY_CONE = 'safety_cone';

    public const string CODE_SAFETY_CONE_WEIGHT = 'safety_cone_weight';

    public const string CODE_SAFETY_CONE_BAR = 'safety_cone_bar';

    public const string CODE_SAFETY_BARRICADE_A = 'safety_barricade_a';

    public const string CODE_SAFETY_BARRICADE_RESIN = 'safety_barricade_resin';

    public const string CODE_SAFETY_EXTINGUISHER = 'safety_extinguisher';

    /**
     * 資材テーブル名明示
     *
     * @var string
     */
    protected $table = 'equipments';

    protected ?EquipmentPresenter $presenterInstance = null;

    /**
     * 自動算定（カラーコーン配置図・消火器算定）が参照する確定管理コード一覧
     *
     * @return array<int, string>
     */
    public static function systemCalculationCodes(): array
    {
        return [
            self::CODE_SAFETY_CONE,
            self::CODE_SAFETY_CONE_WEIGHT,
            self::CODE_SAFETY_CONE_BAR,
            self::CODE_SAFETY_BARRICADE_A,
            self::CODE_SAFETY_BARRICADE_RESIN,
            self::CODE_SAFETY_EXTINGUISHER,
        ];
    }

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): EquipmentPresenter
    {
        return $this->presenterInstance ??= new EquipmentPresenter($this);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'storage_location_id' => 'integer',
            'display_order' => 'integer',
        ];
    }

    /**
     * 分類Enumアクセサ
     */
    public function getCategoryEnumAttribute(): EquipmentCategory
    {
        return EquipmentCategory::tryFrom((string) $this->category) ?? EquipmentCategory::Other;
    }

    /**
     * タイプEnumアクセサ
     */
    public function getTypeEnumAttribute(): EquipmentType
    {
        return EquipmentType::tryFrom((string) $this->type) ?? EquipmentType::Committee;
    }

    /**
     * 持出ルールEnumアクセサ
     */
    public function getCheckoutRuleEnumAttribute(): EquipmentCheckoutRule
    {
        return EquipmentCheckoutRule::tryFrom((string) $this->checkout_rule) ?? EquipmentCheckoutRule::Free;
    }

    /**
     * 区分ミューテータ（Enum または文字列を受け入れ）
     */
    public function setTypeAttribute(EquipmentType|string|null $value): void
    {
        $this->attributes['type'] = $value instanceof EquipmentType ? $value->value : (string) $value;
    }

    /**
     * 持出ルールミューテータ（Enum または文字列を受け入れ）
     */
    public function setCheckoutRuleAttribute(EquipmentCheckoutRule|string|null $value): void
    {
        $this->attributes['checkout_rule'] = $value instanceof EquipmentCheckoutRule ? $value->value : (string) $value;
    }

    /**
     * イベント会社レンタル機材か判定
     */
    public function isRental(): bool
    {
        return $this->type_enum === EquipmentType::Rental;
    }

    /**
     * 私物（個人持ち込み）か判定
     */
    public function isPersonal(): bool
    {
        return $this->type_enum === EquipmentType::Personal;
    }

    /**
     * 搬入出作業明細一覧とのリレーション
     */
    public function logisticsItems(): HasMany
    {
        return $this->hasMany(LogisticsOperationItem::class, 'equipment_id')->ordered();
    }

    /**
     * 定常保管場所（拠点マスター）とのリレーション
     */
    public function storageLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'storage_location_id');
    }

    /**
     * 作成者ユーザーとのリレーション
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * 委員会管理機材のみ抽出するスコープ
     */
    public function scopeCommittee(Builder $query): Builder
    {
        return $query->where('type', 'committee');
    }

    /**
     * イベント会社レンタル機材のみ抽出するスコープ
     */
    public function scopeRental(Builder $query): Builder
    {
        return $query->where('type', 'rental');
    }

    /**
     * 私物資材のみ抽出するスコープ
     */
    public function scopePersonal(Builder $query): Builder
    {
        return $query->where('type', 'personal');
    }

    /**
     * ござ市貸出品マスターとのリレーション (1:N)
     */
    public function gozaRentalItems(): HasMany
    {
        return $this->hasMany(GozaRentalItem::class, 'equipment_id')->ordered();
    }

    /**
     * レンタル参考単価・改定履歴とのリレーション（改定日降順）
     */
    public function rentalPrices(): HasMany
    {
        return $this->hasMany(EquipmentRentalPrice::class, 'equipment_id')->latestFirst();
    }

    /**
     * 最新の現行レンタル参考単価とのリレーション
     */
    public function latestRentalPrice(): HasOne
    {
        return $this->hasOne(EquipmentRentalPrice::class, 'equipment_id')
            ->ofMany(['revised_at' => 'max', 'id' => 'max']);
    }

    /**
     * 開催回次別レンタル発注明細とのリレーション
     */
    public function rentalOrderLines(): HasMany
    {
        return $this->hasMany(RentalOrderLine::class, 'equipment_id');
    }

    /**
     * 現場配置ブース・設備使用機材とのリレーション
     */
    public function layoutItemEquipments(): HasMany
    {
        return $this->hasMany(LayoutItemEquipment::class, 'equipment_id');
    }

    /**
     * ござ市貸出対象として登録可能な資機材のみ抽出するスコープ（パイプテント・パイプテント用三方幕除外）
     */
    public function scopeGozaRentalEligible(Builder $query): Builder
    {
        return $query->whereNotIn('category', EquipmentCategory::gozaDisallowedValues());
    }

    /**
     * 表示順でソートするスコープ
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order', 'asc')->orderBy('id', 'asc');
    }
}
