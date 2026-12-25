<?php

namespace App\Presenters;

use App\Enums\FeatureSettingStatus;
use App\Models\FeatureSetting;
use Carbon\CarbonInterface;

class FeatureSettingPresenter
{
    public function __construct(
        protected FeatureSetting $featureSetting,
    ) {}

    public function statusLabel(?CarbonInterface $now = null): string
    {
        $status = $this->featureSetting->statusEnum($now);
        $openedAt = $this->featureSetting->opened_at?->timezone('Asia/Tokyo');
        $closedAt = $this->featureSetting->closed_at?->timezone('Asia/Tokyo');

        return match ($status) {
            FeatureSettingStatus::Disabled => '停止中（手動）',
            FeatureSettingStatus::Upcoming => '開始前（'.($openedAt?->format('Y/m/d H:i') ?? '').' 開始）',
            FeatureSettingStatus::Closed => '受付終了（'.($closedAt?->format('Y/m/d H:i') ?? '').' 終了）',
            FeatureSettingStatus::Open => '受付中',
        };
    }

    public function closedMessage(?CarbonInterface $now = null): string
    {
        if (! empty($this->featureSetting->notice_message)) {
            return (string) $this->featureSetting->notice_message;
        }

        $status = $this->featureSetting->statusEnum($now);
        $openedAt = $this->featureSetting->opened_at?->timezone('Asia/Tokyo');
        $closedAt = $this->featureSetting->closed_at?->timezone('Asia/Tokyo');

        return match ($status) {
            FeatureSettingStatus::Upcoming => "「{$this->featureSetting->name}」は、".($openedAt?->format('Y年n月j日 H:i') ?? '').' より開始いたします。',
            FeatureSettingStatus::Closed => "「{$this->featureSetting->name}」は、".($closedAt?->format('Y年n月j日 H:i') ?? '').' をもって終了いたしました。',
            default => "現在、「{$this->featureSetting->name}」の受付を停止しております。本部スタッフまで直接お問い合わせください。",
        };
    }
}
