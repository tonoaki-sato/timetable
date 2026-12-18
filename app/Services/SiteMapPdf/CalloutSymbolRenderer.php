<?php

namespace App\Services\SiteMapPdf;

use App\Enums\SiteMapCalloutColor;
use App\Models\SiteMapCallout;
use Dompdf\Adapter\CPDF;

class CalloutSymbolRenderer
{
    public function __construct(
        protected PdfMixedTextRenderer $textRenderer,
    ) {}

    /**
     * 吹き出し（引出線＋ボックス）または独立メモ（ボックスのみ）をPDFへ描画
     */
    public function drawCallout(CPDF $canvas, string $font, SiteMapCallout $callout): void
    {
        $theme = SiteMapCalloutColor::tryFrom((string) ($callout->color_theme instanceof \BackedEnum ? $callout->color_theme->value : $callout->color_theme))
            ?? SiteMapCalloutColor::Amber;
        $borderRgb = $theme->borderRgb();
        $bgRgb = $theme->bgRgb();
        $textRgb = $theme->textRgb();

        $bx = (float) $callout->box_x;
        $by = (float) $callout->box_y;
        $bw = max(20.0, (float) $callout->box_width);
        $bh = max(12.0, (float) $callout->box_height);

        if ((bool) $callout->show_leader) {
            $ax = (float) $callout->anchor_x;
            $ay = (float) $callout->anchor_y;
            $edgeX = max($bx, min($ax, $bx + $bw));
            $edgeY = max($by, min($ay, $by + $bh));

            $canvas->line($ax, $ay, $edgeX, $edgeY, [1.0, 1.0, 1.0], 1.8);
            $canvas->line($ax, $ay, $edgeX, $edgeY, $borderRgb, 0.9);
            $canvas->circle($ax, $ay, 1.8, $borderRgb, null, [], true);
            $canvas->circle($ax, $ay, 0.7, [1.0, 1.0, 1.0], null, [], true);
        }

        // ボックス本体 + 枠線 + 左アクセントバー
        $canvas->filled_rectangle($bx, $by, $bw, $bh, $bgRgb);
        $canvas->rectangle($bx, $by, $bw, $bh, $borderRgb, 0.9);
        $canvas->filled_rectangle($bx, $by, 2.2, $bh, $borderRgb);

        $fontSize = $callout->font_size ? (float) $callout->font_size : 5.4;
        $lineHeight = $fontSize * 1.25;
        $curY = $by + 2.5;
        $textX = $bx + 4.5;
        $maxTextW = max(14.0, $bw - 7.5);

        $title = trim((string) ($callout->title ?? ''));
        if ($title !== '') {
            foreach ($this->textRenderer->wrapMixedText($canvas, $title, $font, $fontSize, $maxTextW, 2, null, true) as $tLine) {
                if ($curY + $lineHeight > $by + $bh - 1.5) {
                    break;
                }
                $this->textRenderer->drawMixedTextTopAligned($canvas, $textX, $curY, $tLine, $font, $fontSize, $borderRgb, null, true);
                $curY += $lineHeight;
            }
        }

        $body = str_replace("\r\n", "\n", (string) $callout->body);
        foreach ($this->textRenderer->wrapMixedText($canvas, $body, $font, $fontSize * 0.92, $maxTextW, 8) as $bLine) {
            if ($curY + $lineHeight > $by + $bh - 1.5) {
                break;
            }
            $this->textRenderer->drawMixedTextTopAligned($canvas, $textX, $curY, $bLine, $font, $fontSize * 0.92, $textRgb);
            $curY += $lineHeight * 0.95;
        }
    }
}
