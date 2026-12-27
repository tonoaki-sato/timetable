<?php

namespace App\Presenters;

use App\Enums\StaffAttribute;
use App\Models\Staff;

class StaffPresenter
{
    public function __construct(
        protected Staff $staff
    ) {}

    /**
     * スタッフ属性 Enum を取得
     */
    public function attributeEnum(): StaffAttribute
    {
        return $this->staff->staff_attribute_enum;
    }

    /**
     * スタッフ属性の日本語ラベルを取得
     */
    public function attributeLabel(): string
    {
        return $this->attributeEnum()->label();
    }

    /**
     * スタッフ属性バッジの Tailwind CSS クラスを取得
     */
    public function attributeBadgeClasses(): string
    {
        return $this->attributeEnum()->badgeClasses();
    }

    /**
     * 幹事または幹事会かどうか
     */
    public function isExecutiveGroup(): bool
    {
        return $this->attributeEnum()->isExecutiveGroup();
    }

    /**
     * PDF出力用の記号（幹事: ★ / 幹事会: ☆ / それ以外: 空文字）を取得
     */
    public function pdfMark(): string
    {
        return $this->attributeEnum()->pdfMark();
    }

    /**
     * PDF出力用の氏名（幹事・幹事会のみ先頭に記号付与）を取得
     */
    public function pdfDisplayName(): string
    {
        return $this->pdfMark().$this->staff->name;
    }

    /**
     * 画面表示用の属性付き氏名を取得（一般は括弧省略、それ以外は括弧付き）
     */
    public function nameWithAttribute(): string
    {
        $attribute = $this->attributeEnum();
        if ($attribute === StaffAttribute::General) {
            return $this->staff->name;
        }

        return "{$this->staff->name}（{$attribute->label()}）";
    }

    /**
     * 専用マイシフトURLを取得
     */
    public function myShiftUrl(): string
    {
        return route('staff.myshift', ['token' => $this->staff->access_token]);
    }

    /**
     * 稼働状態ラベルを取得
     */
    public function statusLabel(): string
    {
        return $this->staff->is_active ? '稼働可能' : '停止中';
    }

    /**
     * 登録経路ラベルを取得
     */
    public function registeredViaLabel(): string
    {
        return $this->staff->registered_via === 'self' ? 'セルフ登録' : '本部登録';
    }

    /**
     * 名札・トークン再発行状況ラベルを取得
     */
    public function reissueStatusLabel(): string
    {
        if ($this->staff->is_reissued) {
            return "再発行 {$this->staff->reissue_count}回目（".($this->staff->token_reissued_at?->format('Y/m/d H:i') ?? '-').'）';
        }

        return '初回発行（未再発行）';
    }

    /**
     * 詳細・編集・削除・QRモーダル連携用ペイロードを構築（access_token 本体は露出させない）
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     kana: ?string,
     *     affiliation: ?string,
     *     staff_attribute: string,
     *     staff_attribute_label: string,
     *     staff_attribute_badge_classes: string,
     *     is_active: bool,
     *     status_label: string,
     *     registered_via: string,
     *     registered_via_label: string,
     *     last_accessed_at: ?string,
     *     is_reissued: bool,
     *     reissue_count: int,
     *     token_reissued_at: ?string,
     *     reissue_status_label: string,
     *     created_at: ?string,
     *     can_update: bool,
     *     can_delete: bool,
     *     can_view_token: bool,
     *     update_url: string,
     *     destroy_url: string,
     *     qr_url: string,
     *     print_card_url: string,
     *     regenerate_token_url: string
     * }
     */
    public function toModalPayload(bool $canUpdate = false, bool $canDelete = false, bool $canViewToken = false): array
    {
        return [
            'id' => $this->staff->id,
            'name' => $this->staff->name,
            'kana' => $this->staff->kana,
            'affiliation' => $this->staff->affiliation,
            'staff_attribute' => $this->attributeEnum()->value,
            'staff_attribute_label' => $this->attributeLabel(),
            'staff_attribute_badge_classes' => $this->attributeBadgeClasses(),
            'is_active' => (bool) $this->staff->is_active,
            'status_label' => $this->statusLabel(),
            'registered_via' => (string) ($this->staff->registered_via ?? 'admin'),
            'registered_via_label' => $this->registeredViaLabel(),
            'last_accessed_at' => $this->staff->last_accessed_at?->format('Y/m/d H:i'),
            'is_reissued' => (bool) $this->staff->is_reissued,
            'reissue_count' => (int) $this->staff->reissue_count,
            'token_reissued_at' => $this->staff->token_reissued_at?->format('Y/m/d H:i'),
            'reissue_status_label' => $this->reissueStatusLabel(),
            'created_at' => $this->staff->created_at?->format('Y/m/d H:i'),
            'can_update' => $canUpdate,
            'can_delete' => $canDelete,
            'can_view_token' => $canViewToken,
            'update_url' => route('staff.update', $this->staff),
            'destroy_url' => route('staff.destroy', $this->staff),
            'qr_url' => $canViewToken ? route('staff.qr', $this->staff) : '',
            'print_card_url' => $canViewToken ? route('staff.print-card', $this->staff) : '',
            'regenerate_token_url' => $canUpdate ? route('staff.regenerate-token', $this->staff) : '',
        ];
    }
}
