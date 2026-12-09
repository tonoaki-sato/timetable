<?php

namespace App\DTOs\Staff;

readonly class StaffQrDataDTO
{
    public function __construct(
        public int $staffId,
        public string $name,
        public ?string $kana,
        public string $staffAttributeLabel,
        public string $staffAttributeBadgeClasses,
        public bool $isActive,
        public bool $isReissued,
        public int $reissueCount,
        public ?string $tokenReissuedAt,
        public string $reissueStatusLabel,
        public string $shiftUrl,
        public string $qrDataUri,
        public string $printCardUrl,
        public string $regenerateTokenUrl,
    ) {}

    /**
     * JSON / ビュー向けの配列形式に変換
     *
     * @return array{
     *     staff_id: int,
     *     name: string,
     *     kana: ?string,
     *     staff_attribute_label: string,
     *     staff_attribute_badge_classes: string,
     *     is_active: bool,
     *     is_reissued: bool,
     *     reissue_count: int,
     *     token_reissued_at: ?string,
     *     reissue_status_label: string,
     *     shift_url: string,
     *     qr_data_uri: string,
     *     print_card_url: string,
     *     regenerate_token_url: string
     * }
     */
    public function toArray(): array
    {
        return [
            'staff_id' => $this->staffId,
            'name' => $this->name,
            'kana' => $this->kana,
            'staff_attribute_label' => $this->staffAttributeLabel,
            'staff_attribute_badge_classes' => $this->staffAttributeBadgeClasses,
            'is_active' => $this->isActive,
            'is_reissued' => $this->isReissued,
            'reissue_count' => $this->reissueCount,
            'token_reissued_at' => $this->tokenReissuedAt,
            'reissue_status_label' => $this->reissueStatusLabel,
            'shift_url' => $this->shiftUrl,
            'qr_data_uri' => $this->qrDataUri,
            'print_card_url' => $this->printCardUrl,
            'regenerate_token_url' => $this->regenerateTokenUrl,
        ];
    }
}
