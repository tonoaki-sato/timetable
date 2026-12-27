<?php

namespace App\Services\VisitorMapPdf;

use App\Services\SiteMapPdf\PdfMixedTextRenderer;
use App\Services\SiteMapPdf\SvgGeometryParser;
use Dompdf\Adapter\CPDF;

class VisitorMapCardRenderer
{
    public function __construct(
        protected SvgGeometryParser $svgParser,
        protected PdfMixedTextRenderer $textRenderer,
        protected VisitorMapPdfShapeHelper $shapeHelper,
    ) {}

    /**
     * プレビュー画面準拠のパステル角丸カード（角丸クリップ左アクセント帯＋2行幅計測切り詰め）を描画
     *
     * @param  list<array<string, mixed>>  $cards
     */
    public function renderCards(
        CPDF $canvas,
        string $font,
        array $cards,
        float $offsetX,
        float $offsetY,
        ?string $fallbackFont = null,
        ?string $fallbackBoldFont = null,
    ): void {
        foreach ($cards as $card) {
            $x = $offsetX + (float) $card['x'];
            $y = $offsetY + (float) $card['y'];
            $w = (float) $card['width'];
            $h = (float) $card['height'];
            $isCancelled = (bool) ($card['is_cancelled'] ?? false);

            $baseRgb = $isCancelled
                ? $this->svgParser->hexToRgb('#94A3B8')
                : $this->svgParser->hexToRgb((string) ($card['color_hex'] ?? '#D9532F'));

            $bgRgb = $isCancelled
                ? $this->svgParser->hexToRgb('#F1F5F9')
                : [
                    1.0 - (1.0 - $baseRgb[0]) * 0.10,
                    1.0 - (1.0 - $baseRgb[1]) * 0.10,
                    1.0 - (1.0 - $baseRgb[2]) * 0.10,
                ];

            $this->shapeHelper->drawRoundedCardWithLeftAccent($canvas, $x, $y, $w, $h, 4.5, 3.2, $bgRgb, $baseRgb, 0.85);

            $titleSize = max(6.6, min(8.6, $h * 0.24));
            $descSize = max(5.8, min(7.2, $h * 0.19));
            $maxTextW = max(20.0, $w - 13.0);

            $badges = (! $isCancelled && is_array($card['amenity_badges'] ?? null)) ? array_values($card['amenity_badges']) : [];
            $measuredBadges = [];
            $badgesTotalW = 0.0;
            $badgeFontSize = max(4.6, min(6.0, $h * 0.175));
            $badgePadX = 2.8;
            $badgeGap = 2.2;

            if ($badges !== []) {
                foreach ($badges as $badge) {
                    $label = trim((string) ($badge['label'] ?? ''));
                    if ($label === '') {
                        continue;
                    }
                    $bw = $this->textRenderer->measureMixedTextWidth($canvas, $label, $font, $badgeFontSize, $fallbackFont, true, $fallbackBoldFont) + $badgePadX * 2.0;
                    $measuredBadges[] = [
                        'label' => $label,
                        'color_hex' => (string) ($badge['color_hex'] ?? '#0F766E'),
                        'width' => $bw,
                    ];
                }

                $badgeCount = count($measuredBadges);
                if ($badgeCount > 0) {
                    $badgesTotalW = array_sum(array_column($measuredBadges, 'width')) + $badgeGap * ($badgeCount - 1);
                    $maxAllowedBadgesW = max(20.0, $maxTextW - 32.0);
                    if ($badgesTotalW > $maxAllowedBadgesW && $badgesTotalW > 0.0) {
                        $scale = $maxAllowedBadgesW / $badgesTotalW;
                        $badgeFontSize = max(4.0, round($badgeFontSize * $scale, 2));
                        $badgePadX = max(1.8, round($badgePadX * $scale, 2));
                        $badgeGap = max(1.5, round($badgeGap * $scale, 2));
                        foreach ($measuredBadges as $i => $item) {
                            $measuredBadges[$i]['width'] = $this->textRenderer->measureMixedTextWidth($canvas, $item['label'], $font, $badgeFontSize, $fallbackFont, true, $fallbackBoldFont) + $badgePadX * 2.0;
                        }
                        $badgesTotalW = array_sum(array_column($measuredBadges, 'width')) + $badgeGap * ($badgeCount - 1);
                    }
                }
            }

            $titleMaxW = $measuredBadges !== []
                ? max(20.0, $maxTextW - $badgesTotalW - 3.5)
                : $maxTextW;

            $pinNum = (int) $card['pin_number'];
            $titleText = $this->textRenderer->truncateMixedText($canvas, $pinNum.'. '.(string) $card['name'], $font, $titleSize, $titleMaxW, $fallbackFont, '…', true, $fallbackBoldFont);
            $descText = $this->textRenderer->truncateMixedText($canvas, (string) ($card['description'] ?? ''), $font, $descSize, $maxTextW, $fallbackFont, '…', false, $fallbackBoldFont);

            $titleRgb = $isCancelled ? $this->svgParser->hexToRgb('#475569') : $this->svgParser->hexToRgb('#3E2723');
            $descRgb = $isCancelled ? $this->svgParser->hexToRgb('#B91C1C') : $this->svgParser->hexToRgb('#475569');

            $lineGap = max(3.0, min(5.5, $h * 0.12));
            $blockH = $descText !== '' ? ($titleSize + $lineGap + $descSize) : $titleSize;
            $titleTopY = $y + max(3.5, ($h - $blockH) / 2.0);

            $this->textRenderer->drawMixedTextTopAligned($canvas, $x + 7.5, $titleTopY, $titleText, $font, $titleSize, $titleRgb, $fallbackFont, true, $fallbackBoldFont);
            if ($measuredBadges !== []) {
                $badgeH = max(7.8, min(10.6, $badgeFontSize + 3.0));
                $badgeY = max($y + 1.8, $titleTopY + ($titleSize - $badgeH) / 2.0);
                $curX = $x + $w - 5.5 - $badgesTotalW;
                foreach ($measuredBadges as $badge) {
                    $bw = (float) $badge['width'];
                    $badgeRgb = $this->svgParser->hexToRgb($badge['color_hex']);
                    $this->shapeHelper->drawRoundedRect($canvas, $curX, $badgeY, $bw, $badgeH, min(2.2, $badgeH / 2.0), $badgeRgb, null, 0.0);
                    $this->textRenderer->drawMixedTextCentered($canvas, $curX + $bw / 2.0, $badgeY + $badgeH / 2.0, $badge['label'], $font, $badgeFontSize, [1.0, 1.0, 1.0], $fallbackFont, true, $fallbackBoldFont);
                    $curX += $bw + $badgeGap;
                }
            }
            if ($descText !== '') {
                $this->textRenderer->drawMixedTextTopAligned($canvas, $x + 7.5, $titleTopY + $titleSize + $lineGap, $descText, $font, $descSize, $descRgb, $fallbackFont, false, $fallbackBoldFont);
            }
        }
    }
}
