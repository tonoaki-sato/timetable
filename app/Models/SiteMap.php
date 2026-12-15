<?php

namespace App\Models;

use App\Enums\SiteMapType;
use App\Presenters\SiteMapPresenter;
use Database\Factories\SiteMapFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * 統合白地図図面ヘッダモデル
 *
 * @property int $id
 * @property int $festival_edition_id
 * @property int $site_base_map_id
 * @property string $title
 * @property SiteMapType|string $map_type
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read FestivalEdition $festivalEdition
 * @property-read SiteBaseMap $siteBaseMap
 * @property-read User|null $createdBy
 * @property-read User|null $updatedBy
 */
#[Fillable([
    'festival_edition_id',
    'site_base_map_id',
    'title',
    'map_type',
    'created_by',
    'updated_by',
])]
class SiteMap extends Model
{
    /** @use HasFactory<SiteMapFactory> */
    use HasFactory;

    protected $table = 'site_maps';

    protected ?SiteMapPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): SiteMapPresenter
    {
        return $this->presenterInstance ??= new SiteMapPresenter($this);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'site_base_map_id' => 'integer',
            'map_type' => SiteMapType::class,
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    /**
     * 図面種別 Enum を安全に取得
     */
    public function mapTypeEnum(): SiteMapType
    {
        if ($this->map_type instanceof SiteMapType) {
            return $this->map_type;
        }

        return SiteMapType::tryFrom((string) $this->map_type) ?? SiteMapType::BoothFacility;
    }

    /**
     * 所属する開催年次
     *
     * @return BelongsTo<FestivalEdition, $this>
     */
    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    /**
     * 使用するベース白地図マスター
     *
     * @return BelongsTo<SiteBaseMap, $this>
     */
    public function siteBaseMap(): BelongsTo
    {
        return $this->belongsTo(SiteBaseMap::class, 'site_base_map_id');
    }

    /**
     * 作成ユーザー
     *
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * 最終更新ユーザー
     *
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * ブース・設備配置一覧
     *
     * @return HasMany<SiteMapPlacement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(SiteMapPlacement::class, 'site_map_id');
    }

    /**
     * カラーコーン配置一覧
     *
     * @return HasMany<ConeMapCone, $this>
     */
    public function coneMapCones(): HasMany
    {
        return $this->hasMany(ConeMapCone::class, 'site_map_id');
    }

    /**
     * コーンバー配置一覧
     *
     * @return HasMany<ConeMapBar, $this>
     */
    public function coneMapBars(): HasMany
    {
        return $this->hasMany(ConeMapBar::class, 'site_map_id');
    }

    /**
     * バリケード配置一覧
     *
     * @return HasMany<ConeMapBarricade, $this>
     */
    public function coneMapBarricades(): HasMany
    {
        return $this->hasMany(ConeMapBarricade::class, 'site_map_id');
    }

    /**
     * カラーコーン配置図の吹き出し一覧
     *
     * @return HasMany<ConeMapCallout, $this>
     */
    public function coneMapCallouts(): HasMany
    {
        return $this->hasMany(ConeMapCallout::class, 'site_map_id');
    }

    /**
     * 搬入・搬出経路一覧（移動順昇順）
     *
     * @return HasMany<SiteMapLogisticsRoute, $this>
     */
    public function logisticsRoutes(): HasMany
    {
        return $this->hasMany(SiteMapLogisticsRoute::class, 'site_map_id')->orderBy('step_number')->orderBy('id');
    }

    /**
     * 搬入・搬出ポイント一覧
     *
     * @return HasMany<SiteMapLogisticsPoint, $this>
     */
    public function logisticsPoints(): HasMany
    {
        return $this->hasMany(SiteMapLogisticsPoint::class, 'site_map_id')->orderBy('display_order')->orderBy('id');
    }

    /**
     * 搬入・搬出経路図の吹き出し一覧
     *
     * @return HasMany<SiteMapLogisticsCallout, $this>
     */
    public function logisticsCallouts(): HasMany
    {
        return $this->hasMany(SiteMapLogisticsCallout::class, 'site_map_id');
    }
}
