<?php

namespace App\Models;

use App\Enums\FeatureSettingStatus;
use App\Presenters\FeatureSettingPresenter;
use App\Support\NavigationCacheInvalidatingBuilder;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Database\Factories\FeatureSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'feature_key',
    'name',
    'description',
    'is_enabled',
    'opened_at',
    'closed_at',
    'notice_message',
])]
#[UseEloquentBuilder(NavigationCacheInvalidatingBuilder::class)]
class FeatureSetting extends Model
{
    /** @use HasFactory<FeatureSettingFactory> */
    use HasFactory;

    /**
     * スタッフセルフ登録機能のキー定数
     */
    public const string FEATURE_STAFF_SELF_REGISTRATION = 'staff_self_registration';

    protected ?FeatureSettingPresenter $presenterInstance = null;

    public function presenter(): FeatureSettingPresenter
    {
        return $this->presenterInstance ??= new FeatureSettingPresenter($this);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * 指定時刻において本機能が利用可能（受付中）かどうかを判定 (Asia/Tokyo基準)
     */
    public function isOpen(?CarbonInterface $now = null): bool
    {
        if (! $this->is_enabled) {
            return false;
        }

        $now = $now ? Carbon::parse($now)->timezone('Asia/Tokyo') : Carbon::now('Asia/Tokyo');
        $openedAt = $this->opened_at?->timezone('Asia/Tokyo');
        $closedAt = $this->closed_at?->timezone('Asia/Tokyo');

        if ($openedAt && $now->lt($openedAt)) {
            return false;
        }

        if ($closedAt && $now->gt($closedAt)) {
            return false;
        }

        return true;
    }

    public function statusEnum(?CarbonInterface $now = null): FeatureSettingStatus
    {
        if (! $this->is_enabled) {
            return FeatureSettingStatus::Disabled;
        }

        $now = $now ? Carbon::parse($now)->timezone('Asia/Tokyo') : Carbon::now('Asia/Tokyo');
        $openedAt = $this->opened_at?->timezone('Asia/Tokyo');
        $closedAt = $this->closed_at?->timezone('Asia/Tokyo');

        if ($openedAt && $now->lt($openedAt)) {
            return FeatureSettingStatus::Upcoming;
        }

        if ($closedAt && $now->gt($closedAt)) {
            return FeatureSettingStatus::Closed;
        }

        return FeatureSettingStatus::Open;
    }

    /**
     * 機能のステータス識別文字列を取得 ('open', 'upcoming', 'closed', 'disabled')
     */
    public function getStatus(?CarbonInterface $now = null): string
    {
        return $this->statusEnum($now)->value;
    }
}
