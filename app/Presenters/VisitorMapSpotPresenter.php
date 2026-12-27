<?php

namespace App\Presenters;

use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorSpotToiletType;
use App\Models\VisitorMapSpot;

class VisitorMapSpotPresenter
{
    public function __construct(
        protected VisitorMapSpot $spot,
    ) {}

    public function effectiveLabel(): string
    {
        $label = trim((string) $this->spot->label_text);

        return $label !== '' ? $label : (string) $this->spot->name;
    }

    public function cardDescription(): string
    {
        if ($this->spot->is_cancelled) {
            return '【当日休止】';
        }

        $desc = trim((string) $this->spot->description);
        if ($desc !== '') {
            return $desc;
        }

        $sub = trim((string) $this->spot->sub_category);

        return $sub !== '' ? $sub : '出店・展示コーナー';
    }

    /**
     * カード右余白レーンに縦並び表示する設備アイコン一覧（当日休止時は非表示）
     *
     * @return list<array{key: string, icon_text: string, label: string, color_hex: string}>
     */
    public function cardAmenityBadges(): array
    {
        if ($this->spot->is_cancelled) {
            return [];
        }

        $badges = [];
        if ($this->spot->toilet_type instanceof VisitorSpotToiletType) {
            $badges[] = [
                'key' => $this->spot->toilet_type === VisitorSpotToiletType::Free ? 'free_toilet' : 'paid_toilet',
                'icon_text' => $this->spot->toilet_type->cardIconText(),
                'label' => $this->spot->toilet_type->label(),
                'color_hex' => $this->spot->toilet_type->colorHex(),
            ];
        }

        if ($this->spot->has_nursing_room) {
            $badges[] = [
                'key' => 'nursing_room',
                'icon_text' => VisitorFacilityKind::Nursing->cardIconText(),
                'label' => VisitorFacilityKind::Nursing->label(),
                'color_hex' => VisitorFacilityKind::Nursing->defaultColor(),
            ];
        }

        return $badges;
    }
}
