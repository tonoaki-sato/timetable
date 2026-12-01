<?php

namespace App\Services\VisitorMapPdf;

use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Enums\VisitorMap\VisitorMapThemeStyle;
use App\Models\VisitorMap;
use App\Services\SiteMapPdf\PdfMixedTextRenderer;
use App\Services\SiteMapPdf\SvgGeometryParser;
use Dompdf\Adapter\CPDF;

class VisitorMapLegendRenderer
{
    public function __construct(
        protected SvgGeometryParser $svgParser,
        protected PdfMixedTextRenderer $textRenderer,
        protected VisitorMapVectorRenderer $vectorRenderer,
    ) {}

    /**
     * 紙面背景・宿場町和枠・左上マスコット/タイトル/凡例・フッターを描画
     *
     * @param  array<string, mixed>  $pageData
     */
    public function renderPageChrome(
        CPDF $canvas,
        string $font,
        VisitorMap $visitorMap,
        array $pageData,
        float $marginPt,
        float $pageW,
        float $pageH,
    ): void {
        $isShukuba = ($visitorMap->theme_style ?? VisitorMapThemeStyle::ShukubaEdo) === VisitorMapThemeStyle::ShukubaEdo;
        $bgRgb = $this->svgParser->hexToRgb((string) ($visitorMap->theme_bg_color ?: '#F9F2E2'));

        // 用紙全体背景
        $canvas->filled_rectangle(0.0, 0.0, $pageW, $pageH, $bgRgb);

        // 宿場町和モダン二重枠
        if ($isShukuba) {
            $crimson = $this->svgParser->hexToRgb('#8B2620');
            $gold = $this->svgParser->hexToRgb('#C59B48');
            $canvas->rectangle($marginPt - 6.0, $marginPt - 6.0, $pageW - ($marginPt - 6.0) * 2.0, $pageH - ($marginPt - 6.0) * 2.0, $crimson, 1.4);
            $canvas->rectangle($marginPt - 3.0, $marginPt - 3.0, $pageW - ($marginPt - 3.0) * 2.0, $pageH - ($marginPt - 3.0) * 2.0, $gold, 0.7);
        }

        $panelRect = $pageData['left_panel_rect'];
        $px = $marginPt + (float) $panelRect['x'];
        $py = $marginPt + (float) $panelRect['y'];
        $pw = (float) $panelRect['width'];
        $ph = (float) $panelRect['height'];
        $section = VisitorMapSection::from((string) ($pageData['section'] ?? 'north'));

        $panelBg = [1.0, 0.992, 0.973];
        $borderRgb = $this->svgParser->hexToRgb($isShukuba ? '#C59B48' : '#CBD5E1');
        $canvas->filled_rectangle($px, $py, $pw, $ph, $panelBg);
        $canvas->rectangle($px, $py, $pw, $ph, $borderRgb, 0.9);

        // 上段ワイドヘッダー vs 左上パネル（two_side_split）を幅比で判別
        $isWideHeader = $pw > $pageW * 0.5;
        $darkBrown = $this->svgParser->hexToRgb('#5C2217');

        if ($isWideHeader) {
            $mascotSize = min($ph - 6.0, 38.0);
            $this->vectorRenderer->renderMascotInBox($canvas, $font, $visitorMap, $section, [
                'x' => $px + 4.0,
                'y' => $py + 3.0,
                'width' => $mascotSize,
                'height' => $mascotSize,
            ]);
            $this->textRenderer->drawMixedText($canvas, $px + $mascotSize + 12.0, $py + 8.0, (string) $pageData['side_title'], $font, 13.0, $darkBrown);
            $this->textRenderer->drawMixedText($canvas, $px + $mascotSize + 12.0, $py + 25.0, (string) ($pageData['side_subtitle'] ?? ''), $font, 8.2, [0.35, 0.32, 0.30]);
        } else {
            // two_side_split: マスコット＋タイトル＋カテゴリ凡例＋施設案内
            $mascotSize = min(54.0, $pw * 0.28);
            $this->vectorRenderer->renderMascotInBox($canvas, $font, $visitorMap, $section, [
                'x' => $px + 6.0,
                'y' => $py + 6.0,
                'width' => $mascotSize,
                'height' => $mascotSize,
            ]);

            $textX = $px + $mascotSize + 12.0;
            $titleText = mb_strimwidth((string) $pageData['side_title'], 0, 18, '…', 'UTF-8');
            $this->textRenderer->drawMixedText($canvas, $textX, $py + 12.0, $titleText, $font, 10.2, $darkBrown);
            $this->textRenderer->drawMixedText($canvas, $textX, $py + 27.0, (string) ($pageData['side_subtitle'] ?? ''), $font, 8.0, $this->svgParser->hexToRgb('#9A3412'));

            if ($visitorMap->show_legend) {
                $legendY = $py + $mascotSize + 14.0;
                $this->textRenderer->drawMixedText($canvas, $px + 8.0, $legendY, '■ 出店カテゴリ', $font, 7.6, $darkBrown);
                $legendY += 12.0;

                foreach ($visitorMap->categories->where('is_visible_in_legend', true)->take(5) as $cat) {
                    if ($legendY + 12.0 > $py + $ph - 24.0) {
                        break;
                    }
                    $catRgb = $this->svgParser->hexToRgb((string) $cat->color_hex);
                    $canvas->circle($px + 13.0, $legendY + 3.5, 3.6, $catRgb, null, [], true);
                    $this->textRenderer->drawMixedText($canvas, $px + 20.0, $legendY, mb_strimwidth((string) $cat->name, 0, 16, '…', 'UTF-8'), $font, 7.2, [0.2, 0.2, 0.2]);
                    $legendY += 12.5;
                }
            }

            // 本陣・トイレ・救護所サマリ
            $noteY = $py + $ph - 20.0;
            $facSummary = $visitorMap->facilities
                ->filter(fn ($f): bool => $f->map_section === $section && $f->show_in_legend)
                ->map(fn ($f): string => ($f->facility_kind ?? VisitorFacilityKind::Toilet)->shortBadge().': '.mb_strimwidth((string) $f->label, 0, 8, '', 'UTF-8'))
                ->unique()
                ->take(3)
                ->implode(' / ');
            if ($facSummary !== '') {
                $this->textRenderer->drawMixedText($canvas, $px + 8.0, $noteY, $facSummary, $font, 6.8, $this->svgParser->hexToRgb('#4A3525'));
            }
        }

        // フッター描画
        $footerRect = $pageData['footer_rect'];
        $fx = $marginPt + (float) $footerRect['x'];
        $fy = $marginPt + (float) $footerRect['y'];
        $fw = (float) $footerRect['width'];
        $canvas->line($fx, $fy, $fx + $fw, $fy, $borderRgb, 0.7);

        $leftInfo = trim((string) ($visitorMap->subtitle ?: '11:00〜17:00（通行止め 10:00〜18:00）'));
        $rightInfo = trim((string) $visitorMap->credit_text);
        if (! empty($visitorMap->footer_note)) {
            $rightInfo = trim($rightInfo.' '.$visitorMap->footer_note);
        }

        $this->textRenderer->drawMixedText($canvas, $fx + 2.0, $fy + 5.0, $leftInfo, $font, 7.2, [0.32, 0.30, 0.28]);
        if ($rightInfo !== '') {
            $rightW = $canvas->get_text_width($rightInfo, $font, 7.2);
            $this->textRenderer->drawMixedText($canvas, max($fx + $fw * 0.45, $fx + $fw - $rightW - 4.0), $fy + 5.0, $rightInfo, $font, 7.2, [0.32, 0.30, 0.28]);
        }
    }
}
