<?php

namespace App\Services\VisitorMap;

use App\DTOs\VisitorMap\VisitorMapPrintLayoutDTO;
use App\Enums\VisitorMap\VisitorMapLayoutTemplate;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use App\Models\VisitorMapSpot;
use Illuminate\Support\Collection;

class VisitorMapPrintLayoutCalculator
{
    private const float MARGIN_PT = 22.68; // 8mm

    /**
     * PDF・ブラウザプレビュー共通の厳密配置座標を計算
     */
    public function calculate(VisitorMap $visitorMap): VisitorMapPrintLayoutDTO
    {
        $paperEnum = $visitorMap->paper_size ?? VisitorMapPaperSize::A3;
        $dims = $paperEnum->dimensionsPt();
        $pageW = $dims['width'];
        $pageH = $dims['height'];
        $margin = self::MARGIN_PT;

        $contentW = $pageW - ($margin * 2.0);
        $contentH = $pageH - ($margin * 2.0);
        $template = $visitorMap->layout_template ?? VisitorMapLayoutTemplate::TwoSideSplit;

        $cardSpots = $visitorMap->spots
            ->filter(fn (VisitorMapSpot $s): bool => (bool) $s->show_in_card_list)
            ->sortBy('pin_number')
            ->values();

        $pages = match ($template) {
            VisitorMapLayoutTemplate::TwoSideSplit => $this->buildTwoSideSplitPages($visitorMap, $cardSpots, $contentW, $contentH),
            VisitorMapLayoutTemplate::Surround6Col => $this->buildSurroundPages($visitorMap, $cardSpots, $contentW, $contentH),
            VisitorMapLayoutTemplate::BottomGrid4Col => $this->buildBottomGridPages($visitorMap, $cardSpots, $contentW, $contentH),
        };

        return new VisitorMapPrintLayoutDTO(
            pageWidthPt: round($pageW, 2),
            pageHeightPt: round($pageH, 2),
            marginPt: round($margin, 2),
            paperSize: $paperEnum->value,
            layoutTemplate: $template->value,
            pages: $pages,
        );
    }

    /**
     * base.pdf 準拠: Page 1 (表面・北側マップ + 5列カード) / Page 2 (裏面・南側マップ + 5列カード)
     *
     * @param  Collection<int, VisitorMapSpot>  $cardSpots
     * @return list<array<string, mixed>>
     */
    protected function buildTwoSideSplitPages(VisitorMap $map, $cardSpots, float $contentW, float $contentH): array
    {
        $sections = [VisitorMapSection::North, VisitorMapSection::South];
        $pages = [];

        foreach ($sections as $idx => $section) {
            $sectionSpots = $cardSpots
                ->filter(fn (VisitorMapSpot $s): bool => ($s->map_section ?? VisitorMapSection::North) === $section)
                ->values();

            $footerH = 20.0;
            $topBandH = min($contentH * 0.44, 326.0);
            $leftPanelW = $contentW * 0.24;
            $gap = 10.0;
            $mapW = $contentW - $leftPanelW - $gap;

            // SVGアスペクト比 (960:330) に合わせて高さ調整
            $mapH = min($topBandH, $mapW * (330.0 / 960.0));
            $headerH = max($mapH, 160.0);

            $cardsTop = $headerH + 10.0;
            $cardsAvailH = max(80.0, $contentH - $cardsTop - $footerH - 4.0);

            $cardRects = $this->packCardGrid($sectionSpots, 0.0, $cardsTop, $contentW, $cardsAvailH, 5, 6.0);

            $pages[] = [
                'page_number' => $idx + 1,
                'section' => $section->value,
                'section_label' => $section->label(),
                'side_title' => $section === VisitorMapSection::North ? $map->title.'（北側）' : $map->title.'（南側）',
                'side_subtitle' => $section === VisitorMapSection::North ? '裏面（南側）もあるよ！' : '表面（北側）もあるよ！',
                'left_panel_rect' => [
                    'x' => 0.0,
                    'y' => 0.0,
                    'width' => round($leftPanelW, 2),
                    'height' => round($headerH, 2),
                ],
                'map_rect' => [
                    'x' => round($leftPanelW + $gap, 2),
                    'y' => round(max(0.0, ($headerH - $mapH) / 2.0), 2),
                    'width' => round($mapW, 2),
                    'height' => round($mapH, 2),
                ],
                'footer_rect' => [
                    'x' => 0.0,
                    'y' => round($contentH - $footerH, 2),
                    'width' => round($contentW, 2),
                    'height' => $footerH,
                ],
                'cards' => $cardRects,
                'amenity_legend' => $this->buildAmenityLegend($cardRects),
            ];
        }

        return $pages;
    }

    /**
     * マップ囲み6列レイアウト
     *
     * @param  Collection<int, VisitorMapSpot>  $cardSpots
     * @return list<array<string, mixed>>
     */
    protected function buildSurroundPages(VisitorMap $map, $cardSpots, float $contentW, float $contentH): array
    {
        $headerH = 44.0;
        $footerH = 20.0;
        $cols = 6;
        $colGap = 6.0;
        $colW = ($contentW - $colGap * ($cols - 1)) / $cols;
        $rowH = 34.0;
        $rowGap = 5.0;

        // 上段1列 + 下段エリア + 左右各1列、中央 4列分をマップに充当
        $topRowY = $headerH + 6.0;
        $topSpots = $cardSpots->slice(0, $cols)->values();
        $topCards = $this->packCardGrid($topSpots, 0.0, $topRowY, $contentW, $rowH, $cols, $colGap);

        $midTop = $topRowY + $rowH + 8.0;
        $mapW = $colW * 4 + $colGap * 3;
        $mapH = min($mapW * (330.0 / 960.0), ($contentH - $midTop - $footerH) * 0.48);

        $leftColSpots = $cardSpots->slice($cols, 5)->values();
        $rightColSpots = $cardSpots->slice($cols + 5, 5)->values();
        $leftCards = $this->packCardGrid($leftColSpots, 0.0, $midTop, $colW, $mapH, 1, $rowGap);
        $rightCards = $this->packCardGrid($rightColSpots, ($colW + $colGap) * 5, $midTop, $colW, $mapH, 1, $rowGap);

        $bottomTop = $midTop + $mapH + 8.0;
        $bottomAvailH = max(60.0, $contentH - $bottomTop - $footerH - 4.0);
        $remaining = $cardSpots->slice($cols + 10)->values();
        $bottomCards = $this->packCardGrid($remaining, 0.0, $bottomTop, $contentW, $bottomAvailH, $cols, $colGap);

        $allCards = array_merge($topCards, $leftCards, $rightCards, $bottomCards);

        return [[
            'page_number' => 1,
            'section' => VisitorMapSection::North->value,
            'section_label' => '全体囲みレイアウト',
            'side_title' => $map->title,
            'side_subtitle' => $map->subtitle,
            'left_panel_rect' => [
                'x' => 0.0,
                'y' => 0.0,
                'width' => round($contentW, 2),
                'height' => $headerH,
            ],
            'map_rect' => [
                'x' => round($colW + $colGap, 2),
                'y' => round($midTop, 2),
                'width' => round($mapW, 2),
                'height' => round($mapH, 2),
            ],
            'footer_rect' => [
                'x' => 0.0,
                'y' => round($contentH - $footerH, 2),
                'width' => round($contentW, 2),
                'height' => $footerH,
            ],
            'cards' => $allCards,
            'amenity_legend' => $this->buildAmenityLegend($allCards),
        ]];
    }

    /**
     * 上下分割4列レイアウト
     *
     * @param  Collection<int, VisitorMapSpot>  $cardSpots
     * @return list<array<string, mixed>>
     */
    protected function buildBottomGridPages(VisitorMap $map, $cardSpots, float $contentW, float $contentH): array
    {
        $headerH = 44.0;
        $footerH = 20.0;
        $mapTop = $headerH + 6.0;
        $mapW = $contentW;
        $mapH = min($contentH * 0.40, $mapW * (330.0 / 960.0));
        $cardsTop = $mapTop + $mapH + 8.0;
        $cardsAvailH = max(80.0, $contentH - $cardsTop - $footerH - 4.0);

        $cards = $this->packCardGrid($cardSpots, 0.0, $cardsTop, $contentW, $cardsAvailH, 4, 7.0);

        return [[
            'page_number' => 1,
            'section' => VisitorMapSection::North->value,
            'section_label' => '上下分割4列レイアウト',
            'side_title' => $map->title,
            'side_subtitle' => $map->subtitle,
            'left_panel_rect' => [
                'x' => 0.0,
                'y' => 0.0,
                'width' => round($contentW, 2),
                'height' => $headerH,
            ],
            'map_rect' => [
                'x' => 0.0,
                'y' => round($mapTop, 2),
                'width' => round($mapW, 2),
                'height' => round($mapH, 2),
            ],
            'footer_rect' => [
                'x' => 0.0,
                'y' => round($contentH - $footerH, 2),
                'width' => round($contentW, 2),
                'height' => $footerH,
            ],
            'cards' => $cards,
            'amenity_legend' => $this->buildAmenityLegend($cards),
        ]];
    }

    /**
     * 指定矩形領域内へ均等グリッドでカードを敷き詰める
     *
     * @param  Collection<int, VisitorMapSpot>  $spots
     * @return list<array<string, mixed>>
     */
    protected function packCardGrid($spots, float $originX, float $originY, float $width, float $height, int $cols, float $gap): array
    {
        $count = $spots->count();
        if ($count === 0) {
            return [];
        }

        $rows = max(1, (int) ceil($count / $cols));
        $cardW = ($width - $gap * max(0, $cols - 1)) / $cols;
        $rawRowH = ($height - $gap * max(0, $rows - 1)) / $rows;
        $cardH = max(20.0, min(44.0, $rawRowH));

        $cards = [];
        foreach ($spots->values() as $idx => $spot) {
            $colIdx = $idx % $cols;
            $rowIdx = intdiv($idx, $cols);
            $x = $originX + $colIdx * ($cardW + $gap);
            $y = $originY + $rowIdx * ($cardH + $gap);

            if ($y + $cardH > $originY + $height + 2.0) {
                break;
            }

            $cards[] = [
                'spot_id' => $spot->id,
                'pin_number' => (int) $spot->pin_number,
                'booth_code' => $spot->booth_code,
                'name' => $spot->name,
                'sub_category' => $spot->sub_category,
                'description' => $spot->presenter()->cardDescription(),
                'is_cancelled' => (bool) $spot->is_cancelled,
                'amenity_badges' => $spot->presenter()->cardAmenityBadges(),
                'color_hex' => ($spot->relationLoaded('category') ? $spot->category?->color_hex : null) ?? '#D9532F',
                'x' => round($x, 2),
                'y' => round($y, 2),
                'width' => round($cardW, 2),
                'height' => round($cardH, 2),
            ];
        }

        return $cards;
    }

    /**
     * ページ内の有効カードに使用されている設備アイコンから規定順・重複なしの凡例リストを生成
     *
     * @param  list<array<string, mixed>>  $cards
     * @return list<array{key: string, icon_text: string, label: string, color_hex: string}>
     */
    protected function buildAmenityLegend(array $cards): array
    {
        $usedByKey = [];
        foreach ($cards as $card) {
            if ((bool) ($card['is_cancelled'] ?? false)) {
                continue;
            }
            $badges = $card['amenity_badges'] ?? [];
            if (! is_array($badges)) {
                continue;
            }
            foreach ($badges as $badge) {
                if (! is_array($badge)) {
                    continue;
                }
                $key = (string) ($badge['key'] ?? '');
                if ($key === '' || array_key_exists($key, $usedByKey)) {
                    continue;
                }
                $usedByKey[$key] = [
                    'key' => $key,
                    'icon_text' => (string) ($badge['icon_text'] ?? ''),
                    'label' => (string) ($badge['label'] ?? ''),
                    'color_hex' => (string) ($badge['color_hex'] ?? '#0F766E'),
                ];
            }
        }

        $orderedKeys = ['free_toilet', 'paid_toilet', 'nursing_room'];
        $legend = [];
        foreach ($orderedKeys as $key) {
            if (array_key_exists($key, $usedByKey)) {
                $legend[] = $usedByKey[$key];
            }
        }

        return $legend;
    }
}
