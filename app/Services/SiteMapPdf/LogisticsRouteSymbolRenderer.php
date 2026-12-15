<?php

namespace App\Services\SiteMapPdf;

use App\Enums\ConeCalloutColor;
use App\Models\SiteMap;
use App\Models\SiteMapLogisticsCallout;
use App\Models\SiteMapLogisticsPoint;
use App\Models\SiteMapLogisticsRoute;
use Dompdf\Adapter\CPDF;
use Illuminate\Database\Eloquent\Collection;

class LogisticsRouteSymbolRenderer
{
    public function __construct(
        protected PdfMixedTextRenderer $textRenderer,
    ) {}

    /**
     * 拠点ポイントピンを描画（補助）
     */
    public function drawPoint(CPDF $canvas, string $font, SiteMapLogisticsPoint $point): void
    {
        $x = (float) $point->pos_x;
        $y = (float) $point->pos_y;
        $typeEnum = $point->pointTypeEnum();
        $rgb = $this->hexToRgb($point->color_hex ?: $typeEnum->defaultColorHex());

        // 白ハロー + 外枠円 + 中心点
        $canvas->circle($x, $y, 5.2, [1.0, 1.0, 1.0], null, [], true);
        $canvas->circle($x, $y, 4.1, $rgb, null, [], true);
        $canvas->circle($x, $y, 1.6, [1.0, 1.0, 1.0], null, [], true);

        $label = trim((string) $point->label);
        if ($label !== '') {
            $tagText = "[{$typeEnum->shortLabel()}] {$label}";
            $textW = $this->textRenderer->measureMixedTextWidth($canvas, $tagText, $font, 5.2);
            $boxX = $x + 6.5;
            $boxY = $y - 4.2;
            $canvas->filled_rectangle($boxX - 1.5, $boxY - 1.0, $textW + 3.0, 7.8, [1.0, 1.0, 1.0]);
            $canvas->rectangle($boxX - 1.5, $boxY - 1.0, $textW + 3.0, 7.8, $rgb, 0.45);
            $this->textRenderer->drawMixedTextTopAligned($canvas, $boxX, $boxY, $tagText, $font, 5.2, [0.059, 0.090, 0.165]);
        }
    }

    /**
     * 移動経路折れ線・進行方向矢印・移動順丸番号バッジ・タイミングラベルを描画（主）
     */
    public function drawRoute(CPDF $canvas, string $font, SiteMapLogisticsRoute $route): void
    {
        $waypoints = is_array($route->waypoints) ? $route->waypoints : [];
        if (count($waypoints) < 2) {
            return;
        }

        $rgb = $this->hexToRgb($route->color_hex ?: $route->directionEnum()->defaultColorHex());
        $strokeWidth = max(1.2, min(6.0, (float) ($route->stroke_width ?: 2.4)));
        $dashStyle = $this->dashArrayForStyle((string) $route->stroke_style, $strokeWidth);

        // 1. 白ハロー下地折れ線
        for ($i = 0; $i < count($waypoints) - 1; $i++) {
            $p1 = $waypoints[$i];
            $p2 = $waypoints[$i + 1];
            $canvas->line(
                (float) $p1['x'],
                (float) $p1['y'],
                (float) $p2['x'],
                (float) $p2['y'],
                [1.0, 1.0, 1.0],
                $strokeWidth + 1.6,
            );
        }

        // 2. 本線描画
        for ($i = 0; $i < count($waypoints) - 1; $i++) {
            $p1 = $waypoints[$i];
            $p2 = $waypoints[$i + 1];
            $x1 = (float) $p1['x'];
            $y1 = (float) $p1['y'];
            $x2 = (float) $p2['x'];
            $y2 = (float) $p2['y'];
            $canvas->line($x1, $y1, $x2, $y2, $rgb, $strokeWidth, $dashStyle);

            // 長区間の中間矢印
            if (hypot($x2 - $x1, $y2 - $y1) >= 48.0 && $i < count($waypoints) - 2) {
                $this->drawArrowHead($canvas, $x1, $y1, ($x1 + $x2) / 2.0, ($y1 + $y2) / 2.0, $rgb, $strokeWidth + 2.2);
            }
        }

        // 3. 終端矢印ヘッド
        $lastIdx = count($waypoints) - 1;
        $prev = $waypoints[$lastIdx - 1];
        $end = $waypoints[$lastIdx];
        $this->drawArrowHead(
            $canvas,
            (float) $prev['x'],
            (float) $prev['y'],
            (float) $end['x'],
            (float) $end['y'],
            $rgb,
            max(6.2, $strokeWidth * 2.5)
        );

        // 4. 始点付近に丸番号バッジ + 移動タイミングラベル（白ハローボックス）
        $start = $waypoints[0];
        $bx = (float) $start['x'];
        $by = (float) $start['y'];
        $stepNum = (int) $route->step_number;

        $canvas->circle($bx, $by, 6.8, [1.0, 1.0, 1.0], null, [], true);
        $canvas->circle($bx, $by, 5.6, $rgb, null, [], true);
        $this->textRenderer->drawMixedTextCentered(
            $canvas,
            $bx,
            $by,
            (string) $stepNum,
            $font,
            6.4,
            [1.0, 1.0, 1.0],
            null,
            true
        );

        $phaseLabel = $route->dayPhaseEnum()->shortLabel();
        $timeRange = $this->formatTimeRange($route);
        $timingLabel = $timeRange !== ''
            ? "#{$stepNum} {$phaseLabel} {$timeRange}"
            : "#{$stepNum} {$phaseLabel}";
        $titleLabel = trim((string) $route->title);
        if ($titleLabel !== '') {
            $timingLabel .= "｜{$titleLabel}";
        }

        $labelText = $this->textRenderer->truncateMixedText($canvas, $timingLabel, $font, 5.4, 155.0);
        $labelW = $this->textRenderer->measureMixedTextWidth($canvas, $labelText, $font, 5.4);
        $lx = $bx + 8.0;
        $ly = $by - 5.0;
        $canvas->filled_rectangle($lx - 1.5, $ly - 1.0, $labelW + 3.5, 8.2, [1.0, 1.0, 1.0]);
        $canvas->rectangle($lx - 1.5, $ly - 1.0, $labelW + 3.5, 8.2, $rgb, 0.55);
        $this->textRenderer->drawMixedTextTopAligned($canvas, $lx, $ly, $labelText, $font, 5.4, [0.059, 0.090, 0.165], null, true);
    }

    /**
     * 吹き出し（注意事項）を描画
     */
    public function drawCallout(CPDF $canvas, string $font, SiteMapLogisticsCallout $callout): void
    {
        $theme = ConeCalloutColor::tryFrom((string) $callout->color_theme) ?? ConeCalloutColor::Blue;
        $borderRgb = $theme->borderRgb();
        $bgRgb = $theme->bgRgb();
        $textRgb = $theme->textRgb();

        $ax = (float) $callout->anchor_x;
        $ay = (float) $callout->anchor_y;
        $bx = (float) $callout->box_x;
        $by = (float) $callout->box_y;
        $bw = max(28.0, (float) $callout->box_width);
        $bh = max(14.0, (float) $callout->box_height);

        $edgeX = max($bx, min($ax, $bx + $bw));
        $edgeY = max($by, min($ay, $by + $bh));

        $canvas->line($ax, $ay, $edgeX, $edgeY, [1.0, 1.0, 1.0], 1.8);
        $canvas->line($ax, $ay, $edgeX, $edgeY, $borderRgb, 0.9);
        $canvas->circle($ax, $ay, 1.8, $borderRgb, null, [], true);
        $canvas->circle($ax, $ay, 0.7, [1.0, 1.0, 1.0], null, [], true);

        $canvas->filled_rectangle($bx, $by, $bw, $bh, $bgRgb);
        $canvas->rectangle($bx, $by, $bw, $bh, $borderRgb, 0.9);
        $canvas->filled_rectangle($bx, $by, 2.2, $bh, $borderRgb);

        $fontSize = $callout->font_size ? (float) $callout->font_size : 5.4;
        $lineHeight = $fontSize * 1.25;
        $curY = $by + 2.5;
        $textX = $bx + 4.5;
        $maxTextW = max(16.0, $bw - 7.5);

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

        foreach ($this->textRenderer->wrapMixedText($canvas, (string) $callout->body, $font, $fontSize * 0.92, $maxTextW, 5) as $bLine) {
            if ($curY + $lineHeight > $by + $bh - 1.5) {
                break;
            }
            $this->textRenderer->drawMixedTextTopAligned($canvas, $textX, $curY, $bLine, $font, $fontSize * 0.92, $textRgb);
            $curY += $lineHeight * 0.95;
        }
    }

    /**
     * 左上凡例エリアに「搬入・搬出 移動順・タイミング一覧表」を描画
     *
     * @param  Collection<int, SiteMapLogisticsRoute>  $routes
     */
    public function drawLegendBox(CPDF $canvas, string $font, SiteMap $siteMap, Collection $routes): void
    {
        $x = 20.0;
        $y = 58.0;
        $w = 278.0;
        $maxVisibleRows = 8;
        $visibleRoutes = $routes->take($maxVisibleRows);
        $rowHeight = 14.0;
        $headerH = 29.0;
        $footerH = 13.0;
        $bodyH = max(18.0, $visibleRoutes->count() * $rowHeight);
        $h = $headerH + $bodyH + $footerH;

        $dark = [0.059, 0.090, 0.165];
        $muted = [0.278, 0.333, 0.412];
        $border = [0.580, 0.639, 0.722];

        $canvas->filled_rectangle($x, $y, $w, $h, [1.0, 1.0, 1.0]);
        $canvas->rectangle($x, $y, $w, $h, $border, 0.8);
        $canvas->filled_rectangle($x, $y, $w, 16.0, [0.945, 0.961, 0.976]);
        $canvas->line($x, $y + 16.0, $x + $w, $y + 16.0, $border, 0.6);

        $editionName = $siteMap->festivalEdition?->name ?? '';
        $headerTitle = $editionName !== ''
            ? "搬入・搬出 移動順・タイミング一覧 ({$editionName})"
            : '搬入・搬出 移動順・タイミング一覧';
        $this->textRenderer->drawMixedTextTopAligned(
            $canvas,
            $x + 6.0,
            $y + 4.0,
            $this->textRenderer->truncateMixedText($canvas, $headerTitle, $font, 6.8, $w - 12.0, null, '…', true),
            $font,
            6.8,
            $dark,
            null,
            true
        );

        // テーブル列ヘッダ: 順 / タイミング・時間帯 / 区分・経路名 / 主な移動機材（従）
        $colHeaderY = $y + 16.0;
        $canvas->filled_rectangle($x, $colHeaderY, $w, 13.0, [0.973, 0.980, 0.988]);
        $canvas->line($x, $colHeaderY + 13.0, $x + $w, $colHeaderY + 13.0, $border, 0.5);

        $colX = [
            'step' => $x + 5.0,
            'timing' => $x + 22.0,
            'route' => $x + 98.0,
            'equip' => $x + 190.0,
        ];
        $this->textRenderer->drawMixedTextTopAligned($canvas, $colX['step'], $colHeaderY + 3.0, '順', $font, 5.4, $muted, null, true);
        $this->textRenderer->drawMixedTextTopAligned($canvas, $colX['timing'], $colHeaderY + 3.0, 'タイミング・時間帯', $font, 5.4, $muted, null, true);
        $this->textRenderer->drawMixedTextTopAligned($canvas, $colX['route'], $colHeaderY + 3.0, '区分・経路名', $font, 5.4, $muted, null, true);
        $this->textRenderer->drawMixedTextTopAligned($canvas, $colX['equip'], $colHeaderY + 3.0, '主な移動機材(従)', $font, 5.4, $muted, null, true);

        $curY = $y + $headerH;
        if ($visibleRoutes->isEmpty()) {
            $this->textRenderer->drawMixedTextTopAligned($canvas, $x + 8.0, $curY + 4.0, '移動経路は未登録です。', $font, 5.6, $muted);
        } else {
            foreach ($visibleRoutes as $route) {
                $rgb = $this->hexToRgb($route->color_hex ?: $route->directionEnum()->defaultColorHex());
                $canvas->circle($colX['step'] + 4.5, $curY + 6.5, 4.2, $rgb, null, [], true);
                $this->textRenderer->drawMixedTextCentered(
                    $canvas,
                    $colX['step'] + 4.5,
                    $curY + 6.5,
                    (string) $route->step_number,
                    $font,
                    5.0,
                    [1.0, 1.0, 1.0],
                    null,
                    true
                );

                $timingStr = trim($route->dayPhaseEnum()->shortLabel().' '.$this->formatTimeRange($route));
                $this->textRenderer->drawMixedTextTopAligned(
                    $canvas,
                    $colX['timing'],
                    $curY + 3.5,
                    $this->textRenderer->truncateMixedText($canvas, $timingStr, $font, 5.2, 72.0),
                    $font,
                    5.2,
                    $dark
                );

                $routeStr = "[{$route->directionEnum()->shortLabel()}] {$route->title}";
                $this->textRenderer->drawMixedTextTopAligned(
                    $canvas,
                    $colX['route'],
                    $curY + 3.5,
                    $this->textRenderer->truncateMixedText($canvas, $routeStr, $font, 5.2, 88.0),
                    $font,
                    5.2,
                    $dark
                );

                $equipParts = [];
                foreach ($route->equipments->take(2) as $req) {
                    $eqName = $req->equipment?->name ?? '機材';
                    $eqUnit = $req->equipment?->unit ?: '個';
                    $equipParts[] = "{$eqName}×{$req->quantity}{$eqUnit}";
                }
                if ($route->equipments->count() > 2) {
                    $equipParts[] = '他'.($route->equipments->count() - 2).'件';
                }
                $equipStr = $equipParts !== [] ? implode(', ', $equipParts) : '—';
                $this->textRenderer->drawMixedTextTopAligned(
                    $canvas,
                    $colX['equip'],
                    $curY + 3.5,
                    $this->textRenderer->truncateMixedText($canvas, $equipStr, $font, 5.0, 82.0),
                    $font,
                    5.0,
                    $muted
                );

                $curY += $rowHeight;
                $canvas->line($x + 4.0, $curY, $x + $w - 4.0, $curY, [0.91, 0.93, 0.96], 0.35);
            }
        }

        $totalRoutes = $routes->count();
        $footerText = $totalRoutes > $maxVisibleRows
            ? "全 {$totalRoutes} ステップ中 先頭 {$maxVisibleRows} 件を表示（主: 移動順・タイミング / 従: 移動機材）"
            : "全 {$totalRoutes} ステップ（主: 移動順・タイミング / 従: 移動機材）";
        $this->textRenderer->drawMixedTextTopAligned($canvas, $x + 6.0, $y + $h - 10.5, $footerText, $font, 5.0, $muted);
    }

    /**
     * 矢印ヘッド描画
     *
     * @param  array{float, float, float}  $rgb
     */
    protected function drawArrowHead(CPDF $canvas, float $x1, float $y1, float $x2, float $y2, array $rgb, float $size): void
    {
        $angle = atan2($y2 - $y1, $x2 - $x1);
        $spread = deg2rad(26.0);
        $p1x = $x2 - $size * cos($angle - $spread);
        $p1y = $y2 - $size * sin($angle - $spread);
        $p2x = $x2 - $size * cos($angle + $spread);
        $p2y = $y2 - $size * sin($angle + $spread);

        $canvas->polygon([$x2, $y2, $p1x, $p1y, $p2x, $p2y], $rgb, null, [], true);
    }

    /**
     * @return list<float>
     */
    protected function dashArrayForStyle(string $style, float $strokeWidth): array
    {
        return match ($style) {
            'dashed' => [max(4.0, $strokeWidth * 2.5), max(3.0, $strokeWidth * 1.6)],
            'dotted' => [max(1.4, $strokeWidth * 0.8), max(2.4, $strokeWidth * 1.4)],
            default => [],
        };
    }

    protected function formatTimeRange(SiteMapLogisticsRoute $route): string
    {
        $start = trim((string) ($route->start_time ?? ''));
        $end = trim((string) ($route->end_time ?? ''));
        if ($start !== '' && $end !== '') {
            return "{$start}-{$end}";
        }
        if ($start !== '') {
            return "{$start}〜";
        }

        return '';
    }

    /**
     * @return array{float, float, float}
     */
    protected function hexToRgb(string $hex): array
    {
        $clean = ltrim(trim($hex), '#');
        if (strlen($clean) === 3) {
            $clean = $clean[0].$clean[0].$clean[1].$clean[1].$clean[2].$clean[2];
        }
        if (strlen($clean) !== 6 || ! ctype_xdigit($clean)) {
            return [0.145, 0.388, 0.922]; // #2563EB
        }

        return [
            round(hexdec(substr($clean, 0, 2)) / 255.0, 3),
            round(hexdec(substr($clean, 2, 2)) / 255.0, 3),
            round(hexdec(substr($clean, 4, 2)) / 255.0, 3),
        ];
    }
}
