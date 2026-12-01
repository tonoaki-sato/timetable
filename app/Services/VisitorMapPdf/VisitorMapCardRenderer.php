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

            $pinNum = (int) $card['pin_number'];
            $titleText = $this->textRenderer->truncateMixedText($canvas, $pinNum.'. '.(string) $card['name'], $font, $titleSize, $maxTextW, $fallbackFont, '…', true, $fallbackBoldFont);
            $descText = $this->textRenderer->truncateMixedText($canvas, (string) ($card['description'] ?? ''), $font, $descSize, $maxTextW, $fallbackFont, '…', false, $fallbackBoldFont);

            $titleRgb = $isCancelled ? $this->svgParser->hexToRgb('#475569') : $this->svgParser->hexToRgb('#3E2723');
            $descRgb = $isCancelled ? $this->svgParser->hexToRgb('#B91C1C') : $this->svgParser->hexToRgb('#475569');

            $lineGap = max(3.0, min(5.5, $h * 0.12));
            $blockH = $descText !== '' ? ($titleSize + $lineGap + $descSize) : $titleSize;
            $titleTopY = $y + max(3.5, ($h - $blockH) / 2.0);

            $this->textRenderer->drawMixedTextTopAligned($canvas, $x + 7.5, $titleTopY, $titleText, $font, $titleSize, $titleRgb, $fallbackFont, true, $fallbackBoldFont);
            if ($descText !== '') {
                $this->textRenderer->drawMixedTextTopAligned($canvas, $x + 7.5, $titleTopY + $titleSize + $lineGap, $descText, $font, $descSize, $descRgb, $fallbackFont, false, $fallbackBoldFont);
            }
        }
    }
}
