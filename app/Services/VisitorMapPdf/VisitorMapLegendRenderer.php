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
        protected VisitorMapPdfShapeHelper $shapeHelper,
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
        ?string $fallbackFont = null,
        ?string $fallbackBoldFont = null,
    ): void {
        $isShukuba = ($visitorMap->theme_style ?? VisitorMapThemeStyle::ShukubaEdo) === VisitorMapThemeStyle::ShukubaEdo;
        $bgRgb = $this->svgParser->hexToRgb((string) ($visitorMap->theme_bg_color ?: '#F9F2E2'));

        // 用紙全体背景
        $canvas->filled_rectangle(0.0, 0.0, $pageW, $pageH, $bgRgb);

        // 宿場町和モダン角丸二重枠（プレビュー画面準拠）
        $crimson = $this->svgParser->hexToRgb('#8B2620');
        $gold = $this->svgParser->hexToRgb('#C59B48');
        $innerSheetBg = $this->svgParser->hexToRgb('#FBF7EC');

        if ($isShukuba) {
            $outerInset = max(6.0, $marginPt - 9.0);
            $innerInset = max(9.5, $marginPt - 4.5);

            $this->shapeHelper->drawRoundedRect(
                $canvas,
                $outerInset,
                $outerInset,
                $pageW - $outerInset * 2.0,
                $pageH - $outerInset * 2.0,
                8.0,
                $bgRgb,
                $crimson,
                1.6,
            );
            $this->shapeHelper->drawRoundedRect(
                $canvas,
                $innerInset,
                $innerInset,
                $pageW - $innerInset * 2.0,
                $pageH - $innerInset * 2.0,
                5.5,
                $innerSheetBg,
                $gold,
                0.85,
            );
        }

        $panelRect = $pageData['left_panel_rect'];
        $px = $marginPt + (float) $panelRect['x'];
        $py = $marginPt + (float) $panelRect['y'];
        $pw = (float) $panelRect['width'];
        $ph = (float) $panelRect['height'];
        $section = VisitorMapSection::from((string) ($pageData['section'] ?? 'north'));

        $panelBg = [1.0, 0.992, 0.973];
        $borderRgb = $this->svgParser->hexToRgb($isShukuba ? '#C59B48' : '#CBD5E1');
        $this->shapeHelper->drawRoundedRect($canvas, $px, $py, $pw, $ph, 6.0, $panelBg, $borderRgb, 0.9);

        // 上段ワイドヘッダー vs 左上パネル（two_side_split）を幅比で判別
        $isWideHeader = $pw > $pageW * 0.5;
        $darkBrown = $this->svgParser->hexToRgb('#5C2217');
        $accentOrange = $this->svgParser->hexToRgb('#9A3412');
        $headerCardBg = $this->svgParser->hexToRgb('#FDF6E8');
        $mascotBg = $this->svgParser->hexToRgb('#FFF8EB');
        $mascotBorder = $this->svgParser->hexToRgb('#E5CFA0');
        $amenityLegend = is_array($pageData['amenity_legend'] ?? null)
            ? array_values(array_filter(
                $pageData['amenity_legend'],
                static fn ($item): bool => is_array($item) && trim((string) ($item['icon_text'] ?? '')) !== '',
            ))
            : [];

        if ($isWideHeader) {
            $mascotSize = min($ph - 8.0, 36.0);
            $mascotX = $px + 5.0;
            $mascotY = $py + ($ph - $mascotSize) / 2.0;

            $this->shapeHelper->drawRoundedRect($canvas, $mascotX, $mascotY, $mascotSize, $mascotSize, 4.0, $mascotBg, $mascotBorder, 0.7);
            $this->vectorRenderer->renderMascotInBox($canvas, $font, $visitorMap, $section, [
                'x' => $mascotX + 2.0,
                'y' => $mascotY + 2.0,
                'width' => $mascotSize - 4.0,
                'height' => $mascotSize - 4.0,
            ], $fallbackFont, $fallbackBoldFont);

            $textX = $mascotX + $mascotSize + 10.0;
            $legendReserveW = 0.0;

            if ($amenityLegend !== []) {
                $facBg = $this->svgParser->hexToRgb('#F9F2E2');
                $facBorder = $this->svgParser->hexToRgb('#DEC99B');
                $facTextColor = $this->svgParser->hexToRgb('#4A3525');
                $legIconH = 9.0;
                $legIconW = round($legIconH * 1.65, 2);
                $legFontSize = 7.0;
                $legPadX = 7.0;
                $legItemGap = 8.0;
                $legIconLabelGap = 2.6;
                $legBoxH = min($ph - 10.0, 22.0);
                $measuredItems = [];
                $totalContentW = 0.0;

                foreach ($amenityLegend as $idx => $item) {
                    $label = (string) ($item['label'] ?? '');
                    $labelW = $this->textRenderer->measureMixedTextWidth($canvas, $label, $font, $legFontSize, $fallbackFont, false, $fallbackBoldFont);
                    $itemW = $legIconW + $legIconLabelGap + $labelW;
                    $measuredItems[] = [
                        'icon_text' => trim((string) $item['icon_text']),
                        'label' => $label,
                        'color_hex' => (string) ($item['color_hex'] ?? '#0F766E'),
                        'width' => $itemW,
                    ];
                    $totalContentW += $itemW + ($idx > 0 ? $legItemGap : 0.0);
                }

                $legBoxW = $totalContentW + $legPadX * 2.0;
                $legBoxX = $px + $pw - 6.0 - $legBoxW;
                $legBoxY = $py + ($ph - $legBoxH) / 2.0;
                $legendReserveW = $legBoxW + 12.0;

                $this->shapeHelper->drawRoundedRect($canvas, $legBoxX, $legBoxY, $legBoxW, $legBoxH, 4.0, $facBg, $facBorder, 0.7);
                $this->drawAmenityLegendRow(
                    canvas: $canvas,
                    font: $font,
                    items: $measuredItems,
                    startX: $legBoxX + $legPadX,
                    centerY: $legBoxY + $legBoxH / 2.0,
                    iconW: $legIconW,
                    iconH: $legIconH,
                    fontSize: $legFontSize,
                    iconLabelGap: $legIconLabelGap,
                    itemGap: $legItemGap,
                    labelColor: $facTextColor,
                    fallbackFont: $fallbackFont,
                    fallbackBoldFont: $fallbackBoldFont,
                );
            }

            $textMaxW = max(80.0, ($px + $pw - 8.0) - $textX - $legendReserveW);
            $titleText = $this->textRenderer->truncateMixedText($canvas, (string) $pageData['side_title'], $font, 12.2, $textMaxW, $fallbackFont, '…', true, $fallbackBoldFont);
            $subText = $this->textRenderer->truncateMixedText($canvas, (string) ($pageData['side_subtitle'] ?? ''), $font, 8.0, $textMaxW, $fallbackFont, '…', false, $fallbackBoldFont);

            $this->textRenderer->drawMixedTextTopAligned($canvas, $textX, $py + 7.5, $titleText, $font, 12.2, $darkBrown, $fallbackFont, true, $fallbackBoldFont);
            if ($subText !== '') {
                $this->textRenderer->drawMixedTextTopAligned($canvas, $textX, $py + 24.5, $subText, $font, 8.0, [0.35, 0.32, 0.30], $fallbackFont, false, $fallbackBoldFont);
            }
        } else {
            // two_side_split: プレビュー左パネル準拠（ヘッダーカード + カテゴリチップ + 施設案内ボックス）
            $uiScale = max(0.74, min(1.0, min($pw / 260.0, $ph / 270.0)));
            $pad = round(7.0 * $uiScale, 2);
            $innerW = $pw - $pad * 2.0;

            $mascotBox = round(48.0 * $uiScale, 1);
            $cardPad = round(5.5 * $uiScale, 2);
            $titleSize = round(9.0 * $uiScale, 2);
            $subSize = round(7.4 * $uiScale, 2);
            $titleLineH = round($titleSize * 1.28, 2);

            $textX = $px + $pad + $cardPad + $mascotBox + 6.5 * $uiScale;
            $titleAvailW = max(40.0, ($px + $pw - $pad - $cardPad) - $textX);
            $titleLines = $this->textRenderer->wrapMixedText($canvas, (string) $pageData['side_title'], $font, $titleSize, $titleAvailW, 3, $fallbackFont, true, $fallbackBoldFont);
            $subtitleText = $this->textRenderer->truncateMixedText($canvas, (string) ($pageData['side_subtitle'] ?? ''), $font, $subSize, $titleAvailW, $fallbackFont, '…', true, $fallbackBoldFont);

            $textBlockH = count($titleLines) * $titleLineH + ($subtitleText !== '' ? $subSize + 3.0 : 0.0);
            $headerCardH = max($mascotBox, $textBlockH) + $cardPad * 2.0;

            // 上部マスコット＋タイトルカード
            $this->shapeHelper->drawRoundedRect($canvas, $px + $pad, $py + $pad, $innerW, $headerCardH, 5.5, $headerCardBg, $borderRgb, 0.8);

            $mascotX = $px + $pad + $cardPad;
            $mascotY = $py + $pad + ($headerCardH - $mascotBox) / 2.0;
            $this->shapeHelper->drawRoundedRect($canvas, $mascotX, $mascotY, $mascotBox, $mascotBox, 4.0, $mascotBg, $mascotBorder, 0.7);
            $this->vectorRenderer->renderMascotInBox($canvas, $font, $visitorMap, $section, [
                'x' => $mascotX + 2.0,
                'y' => $mascotY + 2.0,
                'width' => $mascotBox - 4.0,
                'height' => $mascotBox - 4.0,
            ], $fallbackFont, $fallbackBoldFont);

            $curTextY = $py + $pad + ($headerCardH - $textBlockH) / 2.0;
            foreach ($titleLines as $line) {
                $this->textRenderer->drawMixedTextTopAligned($canvas, $textX, $curTextY, $line, $font, $titleSize, $darkBrown, $fallbackFont, true, $fallbackBoldFont);
                $curTextY += $titleLineH;
            }
            if ($subtitleText !== '') {
                $this->textRenderer->drawMixedTextTopAligned($canvas, $textX, $curTextY + 2.5, $subtitleText, $font, $subSize, $accentOrange, $fallbackFont, true, $fallbackBoldFont);
            }

            // 下部施設サマリーボックス（設備凡例上段＋区切り線＋幅計測ベース自動折り返し施設案内・下端固定）
            $facItems = $visitorMap->facilities
                ->filter(fn ($f): bool => $f->map_section === $section && $f->show_in_legend)
                ->map(fn ($f): string => ($f->facility_kind ?? VisitorFacilityKind::Toilet)->shortBadge().': '.(string) $f->label)
                ->unique()
                ->values();
            $facSummary = $facItems->isNotEmpty() ? $facItems->implode(' ／ ') : '案内施設は右図をご参照ください。';

            $facSize = round(6.8 * $uiScale, 2);
            $facLineH = round($facSize * 1.32, 2);
            $facPadX = round(5.5 * $uiScale, 2);
            $facPadY = round(4.5 * $uiScale, 2);
            $facContentW = max(40.0, $innerW - $facPadX * 2.0);
            $facLines = $this->textRenderer->wrapMixedText($canvas, $facSummary, $font, $facSize, $facContentW, 3, $fallbackFont, false, $fallbackBoldFont);

            $legRowH = 0.0;
            $legDividerGap = 0.0;
            $legIconH = round(7.2 * $uiScale, 2);
            $legIconW = round($legIconH * 1.65, 2);
            $legFontSize = round(6.2 * $uiScale, 2);
            $legIconLabelGap = round(2.0 * $uiScale, 2);
            $legItemGap = round(5.5 * $uiScale, 2);
            $measuredLegendItems = [];

            if ($amenityLegend !== []) {
                $totalLegW = 0.0;
                foreach ($amenityLegend as $idx => $item) {
                    $label = (string) ($item['label'] ?? '');
                    $labelW = $this->textRenderer->measureMixedTextWidth($canvas, $label, $font, $legFontSize, $fallbackFont, false, $fallbackBoldFont);
                    $itemW = $legIconW + $legIconLabelGap + $labelW;
                    $measuredLegendItems[] = [
                        'icon_text' => trim((string) $item['icon_text']),
                        'label' => $label,
                        'color_hex' => (string) ($item['color_hex'] ?? '#0F766E'),
                        'width' => $itemW,
                    ];
                    $totalLegW += $itemW + ($idx > 0 ? $legItemGap : 0.0);
                }

                if ($totalLegW > $facContentW && $totalLegW > 0.0) {
                    $legScale = max(0.72, $facContentW / $totalLegW);
                    $legIconH = round($legIconH * $legScale, 2);
                    $legIconW = round($legIconH * 1.65, 2);
                    $legFontSize = max(4.6, round($legFontSize * $legScale, 2));
                    $legIconLabelGap = max(1.4, round($legIconLabelGap * $legScale, 2));
                    $legItemGap = max(2.6, round($legItemGap * $legScale, 2));
                    foreach ($measuredLegendItems as $i => $mItem) {
                        $lw = $this->textRenderer->measureMixedTextWidth($canvas, $mItem['label'], $font, $legFontSize, $fallbackFont, false, $fallbackBoldFont);
                        $measuredLegendItems[$i]['width'] = $legIconW + $legIconLabelGap + $lw;
                    }
                }

                $legRowH = max($legIconH + 1.5, $legFontSize + 2.5);
                $legDividerGap = round(6.5 * $uiScale, 2);
            }

            $facBoxH = max(16.0, ($legRowH + $legDividerGap) + count($facLines) * $facLineH + $facPadY * 2.0);
            $facBoxY = $py + $ph - $pad - $facBoxH;

            $facBg = $this->svgParser->hexToRgb('#F9F2E2');
            $facBorder = $this->svgParser->hexToRgb('#DEC99B');
            $facTextColor = $this->svgParser->hexToRgb('#4A3525');
            $this->shapeHelper->drawRoundedRect($canvas, $px + $pad, $facBoxY, $innerW, $facBoxH, 4.5, $facBg, $facBorder, 0.7);

            $facTextStartY = $facBoxY + $facPadY;
            if ($measuredLegendItems !== []) {
                $this->drawAmenityLegendRow(
                    canvas: $canvas,
                    font: $font,
                    items: $measuredLegendItems,
                    startX: $px + $pad + $facPadX,
                    centerY: $facTextStartY + $legRowH / 2.0,
                    iconW: $legIconW,
                    iconH: $legIconH,
                    fontSize: $legFontSize,
                    iconLabelGap: $legIconLabelGap,
                    itemGap: $legItemGap,
                    labelColor: $facTextColor,
                    fallbackFont: $fallbackFont,
                    fallbackBoldFont: $fallbackBoldFont,
                );
                $divY = $facTextStartY + $legRowH + ($legDividerGap / 2.0);
                $canvas->line($px + $pad + $facPadX, $divY, $px + $pad + $innerW - $facPadX, $divY, $facBorder, 0.5);
                $facTextStartY += $legRowH + $legDividerGap;
            }

            foreach ($facLines as $lineIdx => $facLine) {
                $this->textRenderer->drawMixedTextTopAligned(
                    $canvas,
                    $px + $pad + $facPadX,
                    $facTextStartY + $lineIdx * $facLineH,
                    $facLine,
                    $font,
                    $facSize,
                    $facTextColor,
                    $fallbackFont,
                    false,
                    $fallbackBoldFont,
                );
            }

            // 中段 出店カテゴリ（プレビュー同一の色枠＋淡色背景チップ）
            if ($visitorMap->show_legend) {
                $legendTop = $py + $pad + $headerCardH + 6.5 * $uiScale;
                $headSize = round(7.6 * $uiScale, 2);
                $this->textRenderer->drawMixedTextTopAligned($canvas, $px + $pad + 1.0, $legendTop, '■ 出店カテゴリ', $font, $headSize, $darkBrown, $fallbackFont, true, $fallbackBoldFont);

                $visibleCategories = $visitorMap->categories->where('is_visible_in_legend', true)->take(6)->values();
                $catCount = $visibleCategories->count();
                if ($catCount > 0) {
                    $chipsStartY = $legendTop + $headSize + 4.5 * $uiScale;
                    $availLegendH = max(20.0, ($facBoxY - 6.0 * $uiScale) - $chipsStartY);
                    $chipGap = round(3.2 * $uiScale, 2);
                    $chipH = min(round(17.5 * $uiScale, 2), max(11.5, ($availLegendH - $chipGap * max(0, $catCount - 1)) / $catCount));
                    $catFontSize = max(5.8, min(round(7.4 * $uiScale, 2), $chipH * 0.48));
                    $chipTextColor = $this->svgParser->hexToRgb('#3E2723');

                    foreach ($visibleCategories as $idx => $cat) {
                        $chipY = $chipsStartY + $idx * ($chipH + $chipGap);
                        if ($chipY + $chipH > $facBoxY - 2.0) {
                            break;
                        }

                        $catRgb = $this->svgParser->hexToRgb((string) $cat->color_hex);
                        $chipBg = [
                            1.0 - (1.0 - $catRgb[0]) * 0.10,
                            1.0 - (1.0 - $catRgb[1]) * 0.10,
                            1.0 - (1.0 - $catRgb[2]) * 0.10,
                        ];

                        $this->shapeHelper->drawRoundedRect($canvas, $px + $pad, $chipY, $innerW, $chipH, 3.5, $chipBg, $catRgb, 0.75);

                        $dotRadius = min(3.4 * $uiScale, $chipH * 0.23);
                        $dotCx = $px + $pad + 7.5 * $uiScale;
                        $dotCy = $chipY + $chipH / 2.0;
                        $canvas->circle($dotCx, $dotCy, $dotRadius, $catRgb, null, [], true);

                        $catTextX = $px + $pad + 14.0 * $uiScale;
                        $catMaxW = max(30.0, $innerW - 18.0 * $uiScale);
                        $catName = $this->textRenderer->truncateMixedText($canvas, (string) $cat->name, $font, $catFontSize, $catMaxW, $fallbackFont, '…', true, $fallbackBoldFont);
                        $this->textRenderer->drawMixedTextAtBaseline(
                            $canvas,
                            $catTextX,
                            $chipY + $chipH / 2.0 + $catFontSize * 0.35,
                            $catName,
                            $font,
                            $catFontSize,
                            $chipTextColor,
                            $fallbackFont,
                            true,
                            $fallbackBoldFont,
                        );
                    }
                }
            }
        }

        // フッター描画（プレビュー準拠の " ／ " 区切り + 二重枠内側へ厳密収容）
        $footerRect = $pageData['footer_rect'];
        $fx = $marginPt + (float) $footerRect['x'];
        $fy = $marginPt + (float) $footerRect['y'];
        $fw = (float) $footerRect['width'];
        $canvas->line($fx, $fy, $fx + $fw, $fy, $borderRgb, 0.75);

        $leftInfo = trim((string) ($visitorMap->subtitle ?: '11:00〜17:00（通行止め 10:00〜18:00）'));
        $rightInfo = implode(' ／ ', array_filter([
            trim((string) $visitorMap->credit_text),
            trim((string) $visitorMap->footer_note),
        ], fn (string $v): bool => $v !== ''));

        $footerSize = max(6.4, min(7.4, $fw / 150.0));
        $footerColor = $this->svgParser->hexToRgb('#5C4B3B');

        $leftW = $this->textRenderer->measureMixedTextWidth($canvas, $leftInfo, $font, $footerSize, $fallbackFont, false, $fallbackBoldFont);
        $rightW = $rightInfo !== '' ? $this->textRenderer->measureMixedTextWidth($canvas, $rightInfo, $font, $footerSize, $fallbackFont, false, $fallbackBoldFont) : 0.0;

        $usableW = max(120.0, $fw - 8.0);
        if ($rightInfo !== '' && ($leftW + $rightW + 16.0) > $usableW) {
            $scaleFactor = ($usableW - 16.0) / max(1.0, $leftW + $rightW);
            $footerSize = max(5.8, round($footerSize * $scaleFactor, 2));
            $leftW = $this->textRenderer->measureMixedTextWidth($canvas, $leftInfo, $font, $footerSize, $fallbackFont, false, $fallbackBoldFont);
            $rightW = $this->textRenderer->measureMixedTextWidth($canvas, $rightInfo, $font, $footerSize, $fallbackFont, false, $fallbackBoldFont);

            if (($leftW + $rightW + 14.0) > $usableW) {
                $maxLeftW = max(60.0, $usableW * 0.48 - 7.0);
                $maxRightW = max(60.0, $usableW - $maxLeftW - 14.0);
                $leftInfo = $this->textRenderer->truncateMixedText($canvas, $leftInfo, $font, $footerSize, $maxLeftW, $fallbackFont);
                $rightInfo = $this->textRenderer->truncateMixedText($canvas, $rightInfo, $font, $footerSize, $maxRightW, $fallbackFont);
                $rightW = $this->textRenderer->measureMixedTextWidth($canvas, $rightInfo, $font, $footerSize, $fallbackFont, false, $fallbackBoldFont);
            }
        } elseif ($leftW > $usableW) {
            $leftInfo = $this->textRenderer->truncateMixedText($canvas, $leftInfo, $font, $footerSize, $usableW, $fallbackFont);
        }

        if ($leftInfo !== '') {
            $this->textRenderer->drawMixedTextTopAligned($canvas, $fx + 2.0, $fy + 5.0, $leftInfo, $font, $footerSize, $footerColor, $fallbackFont);
        }
        if ($rightInfo !== '') {
            $rightX = max($fx + 2.0, $fx + $fw - $rightW - 2.0);
            $this->textRenderer->drawMixedTextTopAligned($canvas, $rightX, $fy + 5.0, $rightInfo, $font, $footerSize, $footerColor, $fallbackFont);
        }
    }

    /**
     * 設備アイコン（カプセル型 WC / 授乳）＋ラベルを1行横並びで描画
     *
     * @param  list<array{icon_text: string, label: string, color_hex: string, width: float}>  $items
     * @param  array{float, float, float}  $labelColor
     */
    protected function drawAmenityLegendRow(
        CPDF $canvas,
        string $font,
        array $items,
        float $startX,
        float $centerY,
        float $iconW,
        float $iconH,
        float $fontSize,
        float $iconLabelGap,
        float $itemGap,
        array $labelColor,
        ?string $fallbackFont = null,
        ?string $fallbackBoldFont = null,
    ): void {
        $curX = $startX;
        $iconY = $centerY - $iconH / 2.0;
        $rx = $iconH / 2.0;

        foreach ($items as $item) {
            $iconText = $item['icon_text'];
            $badgeRgb = $this->svgParser->hexToRgb($item['color_hex']);

            $this->shapeHelper->drawRoundedRect($canvas, $curX, $iconY, $iconW, $iconH, $rx, $badgeRgb, null, 0.0);

            $isAsciiOnly = preg_match('/^[\x20-\x7E]+$/', $iconText) === 1;
            $iconFontSize = $isAsciiOnly ? ($iconH * 0.56) : ($iconH * 0.50);
            $measuredW = $this->textRenderer->measureMixedTextWidth($canvas, $iconText, $font, $iconFontSize, $fallbackFont, true, $fallbackBoldFont);
            $maxIconTextW = max(3.5, $iconW - 2.4);
            if ($measuredW > $maxIconTextW && $measuredW > 0.0) {
                $iconFontSize = max(3.2, $iconFontSize * ($maxIconTextW / $measuredW));
            }

            $this->textRenderer->drawMixedTextCentered(
                $canvas,
                $curX + $iconW / 2.0,
                $centerY,
                $iconText,
                $font,
                $iconFontSize,
                [1.0, 1.0, 1.0],
                $fallbackFont,
                true,
                $fallbackBoldFont,
            );

            $labelX = $curX + $iconW + $iconLabelGap;
            $this->textRenderer->drawMixedTextAtBaseline(
                $canvas,
                $labelX,
                $centerY + $fontSize * 0.35,
                $item['label'],
                $font,
                $fontSize,
                $labelColor,
                $fallbackFont,
                false,
                $fallbackBoldFont,
            );

            $curX += $item['width'] + $itemGap;
        }
    }
}
