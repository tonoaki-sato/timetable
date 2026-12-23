<?php

namespace App\Models;

use App\Enums\SectionRequestStatus;
use App\Enums\SectionRequestType;
use App\Presenters\SectionRequestPresenter;
use App\Support\NavigationCacheInvalidatingBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'festival_edition_id',
    'section_id',
    'target_date',
    'requested_by_staff_id',
    'request_type',
    'requested_count',
    'equipment_name',
    'reason',
    'status',
    'resolved_by_user_id',
    'resolved_at',
])]
#[UseEloquentBuilder(NavigationCacheInvalidatingBuilder::class)]
class SectionRequest extends Model
{
    protected ?SectionRequestPresenter $presenterInstance = null;

    /**
     * 表示用 Presenter インスタンスを取得
     */
    public function presenter(): SectionRequestPresenter
    {
        return $this->presenterInstance ??= new SectionRequestPresenter($this);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'festival_edition_id' => 'integer',
            'section_id' => 'integer',
            'target_date' => 'date',
            'requested_count' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * target_date のミューテタ（DB保存時に Y-m-d 形式を担保）
     */
    public function setTargetDateAttribute(mixed $value): void
    {
        $this->attributes['target_date'] = $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : (is_string($value) ? substr($value, 0, 10) : $value);
    }

    /**
     * 対象開催回次とのリレーション
     *
     * @return BelongsTo<FestivalEdition, $this>
     */
    public function festivalEdition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    /**
     * 要請元の担当班マスターとのリレーション
     *
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    /**
     * 申請した班長スタッフとのリレーション
     *
     * @return BelongsTo<Staff, $this>
     */
    public function requestedByStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'requested_by_staff_id');
    }

    /**
     * 要請・申請を処理した管理者ユーザーとのリレーション
     *
     * @return BelongsTo<User, $this>
     */
    public function resolvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    /**
     * 要請・申請種別 Enum
     */
    public function getRequestTypeEnumAttribute(): ?SectionRequestType
    {
        return SectionRequestType::tryFrom((string) $this->request_type);
    }

    /**
     * 対応ステータス Enum
     */
    public function getStatusEnumAttribute(): ?SectionRequestStatus
    {
        return SectionRequestStatus::tryFrom((string) $this->status);
    }
}
