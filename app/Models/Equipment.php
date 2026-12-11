<?php

namespace App\Models;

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
    'type',
    'unit',
    'storage_location_id',
    'owner_staff_id',
    'description',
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
            'owner_staff_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    /**
     * タイプEnumアクセサ
     */
    public function getTypeEnumAttribute(): EquipmentType
    {
        return EquipmentType::tryFrom((string) $this->type) ?? EquipmentType::Committee;
    }

    /**
     * 区分ミューテータ（Enum または文字列を受け入れ）
     */
    public function setTypeAttribute(EquipmentType|string|null $value): void
    {
        $this->attributes['type'] = $value instanceof EquipmentType ? $value->value : (string) $value;
    }

    /**
     * 実行委員会備品か判定
     */
    public function isCommittee(): bool
    {
        return $this->type_enum === EquipmentType::Committee;
    }

    /**
     * イベント会社レンタル機材か判定
     */
    public function isRental(): bool
    {
        return $this->type_enum === EquipmentType::Rental;
    }

    /**
     * 個人持込機材か判定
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
     * 保管場所（拠点マスター）とのリレーション
     */
    public function storageLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'storage_location_id');
    }

    /**
     * 所有者（スタッフマスター）とのリレーション
     */
    public function ownerStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'owner_staff_id');
    }

    /**
     * 開催年次別の必要数量・在庫数・持込数とのリレーション
     */
    public function editionEquipments(): HasMany
    {
        return $this->hasMany(FestivalEditionEquipment::class, 'equipment_id');
    }

    /**
     * 作成者ユーザーとのリレーション
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * 委員会備品のみ抽出するスコープ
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
     * 個人持込機材のみ抽出するスコープ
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
     * デフォルト順（区分 → 品名 → ID の昇順）でソートするスコープ
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy('equipments.type', 'asc')
            ->orderBy('equipments.name', 'asc')
            ->orderBy('equipments.id', 'asc');
    }
}
