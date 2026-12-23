<?php

namespace App\Presenters;

use App\Models\SectionRequest;

class SectionRequestPresenter
{
    public function __construct(
        protected SectionRequest $sectionRequest
    ) {}

    /**
     * 要請・申請種別の日本語表示ラベルを取得
     */
    public function typeLabel(): string
    {
        return $this->sectionRequest->request_type_enum?->label()
            ?? (string) $this->sectionRequest->request_type;
    }

    /**
     * 対応ステータスの日本語表示ラベルを取得
     */
    public function statusLabel(): string
    {
        return $this->sectionRequest->status_enum?->label()
            ?? (string) $this->sectionRequest->status;
    }
}
