<?php

namespace App\DTOs;

/**
 * 準備モードのセットアップ・完了度チェックリスト項目
 */
readonly class ReadinessItemDTO
{
    public function __construct(
        public string $key,
        public string $category,
        public string $icon,
        public string $title,
        public string $status,
        public string $summary,
        public string $actionLabel,
        public string $actionUrl,
        public int $issueCount = 0,
    ) {}

    public function isOk(): bool
    {
        return $this->status === 'ok';
    }

    public function badgeClasses(): string
    {
        return match ($this->status) {
            'ok' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'warning' => 'bg-amber-50 text-amber-800 border-amber-200',
            default => 'bg-red-50 text-red-700 border-red-200',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'ok' => '完了',
            'warning' => '要確認',
            default => '未完了',
        };
    }
}
