<?php

namespace App\Models;

use App\Enums\BoothFacilityCategory;
use App\Enums\Goza\GozaMemberType;
use App\Enums\Vendor\VendorContactMethod;
use App\Presenters\VendorPresenter;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'name_kana',
    'member_type',
    'is_roadside',
    'roadside_landmark',
    'contact_person',
    'contact',
    'email',
    'contact_method',
    'address',
    'is_watchlisted',
    'notes',
])]
class Vendor extends Model
{
    /** @use HasFactory<VendorFactory> */
    use HasFactory;

    protected ?VendorPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): VendorPresenter
    {
        return $this->presenterInstance ??= new VendorPresenter($this);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_roadside' => 'boolean',
            'is_watchlisted' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function getMemberTypeEnumAttribute(): GozaMemberType
    {
        return GozaMemberType::tryFrom((string) $this->member_type) ?? GozaMemberType::General;
    }

    public function getContactMethodEnumAttribute(): VendorContactMethod
    {
        return VendorContactMethod::tryFrom((string) $this->contact_method) ?? VendorContactMethod::Email;
    }

    /**
     * アサインされたブース一覧とのリレーション (1:N)
     */
    public function boothFacilityMasters(): HasMany
    {
        return $this->hasMany(BoothFacilityMaster::class, 'vendor_id')
            ->whereIn('category', BoothFacilityCategory::boothValues())
            ->orderBy('id', 'asc');
    }

    /**
     * ござ市申込履歴一覧とのリレーション (1:N)
     */
    public function gozaApplications(): HasMany
    {
        return $this->hasMany(GozaApplication::class, 'vendor_id')->orderByDesc('applied_at');
    }

    /**
     * 開催回別評価履歴一覧とのリレーション (1:N)
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(VendorEvaluation::class, 'vendor_id')->orderByDesc('id');
    }

    /**
     * 相性NG・隣接希望（この出店者を起点とする関係）
     */
    public function relations(): HasMany
    {
        return $this->hasMany(VendorRelation::class, 'vendor_id')->orderBy('id');
    }

    /**
     * 相性NG・隣接希望（相手側として登録された関係）
     */
    public function inverseRelations(): HasMany
    {
        return $this->hasMany(VendorRelation::class, 'related_vendor_id')->orderBy('id');
    }

    /**
     * キーワード検索スコープ（名称・よみ・担当者・連絡先・メール）
     */
    public function scopeSearch(Builder $query, ?string $keyword, bool $includeSensitive = true): Builder
    {
        if (! $keyword) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($keyword, $includeSensitive) {
            $q->where('name', 'like', "%{$keyword}%")
                ->orWhere('name_kana', 'like', "%{$keyword}%")
                ->orWhere('roadside_landmark', 'like', "%{$keyword}%");

            if ($includeSensitive) {
                $q->orWhere('contact_person', 'like', "%{$keyword}%")
                    ->orWhere('contact', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%");
            }
        });
    }
}
