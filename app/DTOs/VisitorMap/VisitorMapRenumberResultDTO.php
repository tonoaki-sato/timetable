<?php

namespace App\DTOs\VisitorMap;

readonly class VisitorMapRenumberResultDTO
{
    /**
     * @param  list<array{id: int, pin_number: int, display_order: int}>  $previousNumbers
     */
    public function __construct(
        public int $activeCount,
        public int $hiddenCount,
        public int $changedCount,
        public array $previousNumbers,
    ) {}

    public function summaryMessage(): string
    {
        if ($this->activeCount === 0 && $this->hiddenCount === 0) {
            return '対象スポットがありません';
        }

        if ($this->hiddenCount > 0 && $this->activeCount > 0) {
            return "空間位置順に連番整理しました（表示 {$this->activeCount}件: #1〜#{$this->activeCount} ／ 非表示 {$this->hiddenCount}件を末尾退避）";
        }

        if ($this->hiddenCount > 0 && $this->activeCount === 0) {
            return "全スポットが非表示のため末尾順で整理しました（非表示 {$this->hiddenCount}件）";
        }

        return "空間位置順に連番整理しました（{$this->activeCount}件: #1〜#{$this->activeCount}）";
    }

    /**
     * @return array{active_count: int, hidden_count: int, changed_count: int}
     */
    public function toSummaryArray(): array
    {
        return [
            'active_count' => $this->activeCount,
            'hidden_count' => $this->hiddenCount,
            'changed_count' => $this->changedCount,
        ];
    }
}
