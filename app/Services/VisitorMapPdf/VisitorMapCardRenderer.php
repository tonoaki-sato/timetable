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
    ) {}

    /**
     * base.pdf スタイルのパステル背景スリムカード（2行＋番号・カテゴリ色枠）を描画
     *
     * @param  list<array<string, mixed>>  $cards
     */
    public function renderCards(CPDF $canvas, string $font, array $cards, float $offsetX, float $offsetY): void
    {
        foreach ($cards as $card) {
            $x = $offsetX + (float) $card['x'];
            $y = $offsetY + (float) $card['y'];
            $w = (float) $card['width'];
            $h = (float) $card['height'];
            $isCancelled = (bool) ($card['is_cancelled'] ?? false);

            $baseRgb = $isCancelled
                ? [0.58, 0.64, 0.72]
                : $this->svgParser->hexToRgb((string) ($card['color_hex'] ?? '#D9532F'));

            // パステル背景（カテゴリ色を薄く白に混ぜる）
            $bgRgb = [
                1.0 - (1.0 - $baseRgb[0]) * 0.12,
                1.0 - (1.0 - $baseRgb[1]) * 0.12,
                1.0 - (1.0 - $baseRgb[2]) * 0.12,
            ];

            $canvas->filled_rectangle($x, $y, $w, $h, $bgRgb);
            $canvas->rectangle($x, $y, $w, $h, $baseRgb, 0.85);
            // 左アクセント帯
            $canvas->filled_rectangle($x, $y, 3.0, $h, $baseRgb);

            $titleSize = max(6.4, min(8.2, $h * 0.27));
            $descSize = max(5.6, min(6.9, $h * 0.22));
            $maxTitleChars = max(10, (int) floor(($w - 12.0) / ($titleSize * 0.85)));
            $maxDescChars = max(12, (int) floor(($w - 12.0) / ($descSize * 0.82)));

            $pinNum = (int) $card['pin_number'];
            $titleText = mb_strimwidth($pinNum.'. '.(string) $card['name'], 0, $maxTitleChars, '…', 'UTF-8');
            $descText = mb_strimwidth((string) ($card['description'] ?? ''), 0, $maxDescChars, '…', 'UTF-8');

            $titleRgb = $isCancelled ? [0.40, 0.45, 0.52] : [0.18, 0.12, 0.08];
            $descRgb = $isCancelled ? [0.68, 0.18, 0.18] : [0.28, 0.25, 0.22];

            $this->textRenderer->drawMixedText($canvas, $x + 6.0, $y + max(3.5, $h * 0.14), $titleText, $font, $titleSize, $titleRgb);
            if ($descText !== '') {
                $this->textRenderer->drawMixedText($canvas, $x + 6.0, $y + max(13.0, $h * 0.56), $descText, $font, $descSize, $descRgb);
            }
        }
    }
}
