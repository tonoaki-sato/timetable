<?php

namespace App\Services\SiteMapPdf;

use App\Enums\LogisticsDayPhase;
use App\Models\SiteMap;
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
     * 拠点ポイントピンを描画
     */
    public function drawPoint(CPDF $canvas, string $font, SiteMapLogisticsPoint $point): void
    {
        $x = (float) $point->pos_x;
        $y = (float) $point->pos_y;
        $typeEnum = $point->pointTypeEnum();
        $rgb = $this->hexToRgb($point->color_hex ?: $typeEnum->defaultColorHex());

        // 白ハロー + 外枠円 + 中心点
        $canvas->circle($x, $y, 5.4, [1.0, 1.0, 1.0], null, [], true);
        $canvas->circle($x, $y, 4.2, $rgb, null, [], true);
        $canvas->circle($x, $y, 1.6, [1.0, 1.0, 1.0], null, [], true);

        $label = trim((string) $point->label);
        if ($label !== '') {
            $tagText = "[{$typeEnum->shortLabel()}] {$label}";
            $textW = $this->textRenderer->measureMixedTextWidth($canvas, $tagText, $font, 5.2);
            $boxX = $x + 6.5;
            $boxY = $y - 4.4;
            $canvas->filled_rectangle($boxX - 1.5, $boxY - 1.0, $textW + 3.2, 8.0, [1.0, 1.0, 1.0]);
            $canvas->rectangle($boxX - 1.5, $boxY - 1.0, $textW + 3.2, 8.0, $rgb, 0.5);
            $this->textRenderer->drawMixedTextTopAligned($canvas, $boxX, $boxY, $tagText, $font, 5.2, [0.059, 0.090, 0.165], null, true);
        }
    }

    /**
     * 移動経路の折れ線・進行方向矢印（中間＋終端）を描画
     */
    public function drawRouteLine(CPDF $canvas, SiteMapLogisticsRoute $route): void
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
                $strokeWidth + 1.8,
            );
        }

        // 2. 本線描画 + 長区間中間矢印
        for ($i = 0; $i < count($waypoints) - 1; $i++) {
            $p1 = $waypoints[$i];
            $p2 = $waypoints[$i + 1];
            $x1 = (float) $p1['x'];
            $y1 = (float) $p1['y'];
            $x2 = (float) $p2['x'];
            $y2 = (float) $p2['y'];
            $canvas->line($x1, $y1, $x2, $y2, $rgb, $strokeWidth, $dashStyle);

            if (hypot($x2 - $x1, $y2 - $y1) >= 56.0 && $i < count($waypoints) - 2) {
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
    }

    /**
     * 移動経路の丸番号バッジ & 2行情報ボックス（1行目: タイミング・経路名・主体 / 2行目: 積載機材サマリー）
     */
    public function drawRouteLabel(CPDF $canvas, string $font, SiteMapLogisticsRoute $route, bool $showEqBadges = true): void
    {
        $waypoints = is_array($route->waypoints) ? $route->waypoints : [];
        if (count($waypoints) < 2) {
            return;
        }

        $rgb = $this->hexToRgb($route->color_hex ?: $route->directionEnum()->defaultColorHex());
        $stepNum = (int) $route->step_number;
        $mid = $waypoints[intdiv(count($waypoints), 2)];
        $hasManualPos = $route->label_pos_x !== null && $route->label_pos_y !== null;
        $bx = $hasManualPos ? (float) $route->label_pos_x : (float) $mid['x'];
        $by = $hasManualPos ? (float) $route->label_pos_y : (float) $mid['y'];

        // 手動移動時は経路中点への細い引出線
        if ($hasManualPos) {
            $canvas->line((float) $mid['x'], (float) $mid['y'], $bx, $by, $rgb, 0.55, [2.0, 2.0]);
        }

        // 丸番号バッジ
        $canvas->circle($bx, $by, 6.8, [1.0, 1.0, 1.0], null, [], true);
        $canvas->circle($bx, $by, 5.6, $rgb, null, [], true);
        $this->textRenderer->drawMixedTextCentered(
            $canvas,
            $bx,
            $by,
            (string) $stepNum,
            $font,
            6.2,
            [1.0, 1.0, 1.0],
            null,
            true
        );

        // 1行目: タイミング・時間帯・経路タイトル・作業主体
        $phaseLabel = $route->dayPhaseEnum()->shortLabel();
        $timeRange = $this->formatTimeRange($route);
        $headerParts = ["#{$stepNum}", $phaseLabel];
        if ($timeRange !== '') {
            $headerParts[] = $timeRange;
        }
        $line1Raw = implode(' ', $headerParts);
        $titleLabel = trim((string) $route->title);
        if ($titleLabel !== '') {
            $line1Raw .= "｜{$titleLabel}";
        }
        $opLabel = trim((string) ($route->operator_label ?? ''));
        if ($opLabel !== '') {
            $line1Raw .= " [{$opLabel}]";
        }
        $line1 = $this->textRenderer->truncateMixedText($canvas, $line1Raw, $font, 5.0, 168.0);
        $line1W = $this->textRenderer->measureMixedTextWidth($canvas, $line1, $font, 5.0);

        // 2行目: 積載機材サマリー（任意）
        $line2 = '';
        $line2W = 0.0;
        if ($showEqBadges && $route->equipments->isNotEmpty()) {
            $eqParts = [];
            foreach ($route->equipments->take(3) as $req) {
                $eqName = $req->equipment?->name ?? '機材';
                $eqUnit = $req->equipment?->unit ?: '個';
                $eqParts[] = "{$eqName}×{$req->quantity}{$eqUnit}";
            }
            if ($route->equipments->count() > 3) {
                $eqParts[] = '他'.($route->equipments->count() - 3).'件';
            }
            $line2 = $this->textRenderer->truncateMixedText($canvas, '機材: '.implode(', ', $eqParts), $font, 4.4, 168.0);
            $line2W = $this->textRenderer->measureMixedTextWidth($canvas, $line2, $font, 4.4);
        }

        $boxW = max($line1W, $line2W) + 5.0;
        $boxH = $line2 !== '' ? 14.2 : 8.2;
        $lx = $bx + 7.8;
        $ly = $by - ($boxH / 2.0);

        $canvas->filled_rectangle($lx - 1.5, $ly - 0.8, $boxW, $boxH, [1.0, 1.0, 1.0]);
        $canvas->rectangle($lx - 1.5, $ly - 0.8, $boxW, $boxH, $rgb, 0.55);
        $this->textRenderer->drawMixedTextTopAligned($canvas, $lx + 0.5, $ly + 0.4, $line1, $font, 5.0, [0.059, 0.090, 0.165], null, true);

        if ($line2 !== '') {
            $this->textRenderer->drawMixedTextTopAligned($canvas, $lx + 0.5, $ly + 7.0, $line2, $font, 4.4, [0.192, 0.180, 0.506]);
        }
    }

    /**
     * A3 1枚完結「搬入・搬出 移動順・発着・機材・注意点一覧表」（最大16件動的調整）
     *
     * @param  Collection<int, SiteMapLogisticsRoute>  $routes
     */
    public function drawLegendBox(CPDF $canvas, string $font, SiteMap $siteMap, Collection $routes, ?string $phaseFilter = null): void
    {
        $x = 20.0;
        $y = 58.0;
        $w = 330.0;
        $totalRoutes = $routes->count();
        $maxVisibleRows = 16;
        $visibleRoutes = $routes->take($maxVisibleRows);
        $isCompact = $visibleRoutes->count() > 8;
        $rowHeight = $isCompact ? 11.2 : 14.0;
        $rowFontSize = $isCompact ? 4.4 : 4.9;
        $headerH = 29.0;
        $footerH = 12.5;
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
        $phaseEnum = $phaseFilter ? LogisticsDayPhase::tryFrom($phaseFilter) : null;
        $titleParts = ['搬入・搬出 移動順一覧'];
        if ($editionName !== '') {
            $titleParts[] = "({$editionName})";
        }
        if ($phaseEnum !== null) {
            $titleParts[] = "【絞り込み: {$phaseEnum->shortLabel()}】";
        }
        $headerTitle = implode(' ', $titleParts);

        $this->textRenderer->drawMixedTextTopAligned(
            $canvas,
            $x + 6.0,
            $y + 4.0,
            $this->textRenderer->truncateMixedText($canvas, $headerTitle, $font, 6.5, $w - 12.0, null, '…', true),
            $font,
            6.5,
            $dark,
            null,
            true
        );

        // 5列ヘッダ: 順 / タイミング / 出発→到着・経路名(主体) / 積載機材 / 注意点
        $colHeaderY = $y + 16.0;
        $canvas->filled_rectangle($x, $colHeaderY, $w, 13.0, [0.973, 0.980, 0.988]);
        $canvas->line($x, $colHeaderY + 13.0, $x + $w, $colHeaderY + 13.0, $border, 0.5);

        $colX = [
            'step' => $x + 4.0,
            'timing' => $x + 19.0,
            'route' => $x + 81.0,
            'equip' => $x + 185.0,
            'notes' => $x + 266.0,
        ];
        $this->textRenderer->drawMixedTextTopAligned($canvas, $colX['step'], $colHeaderY + 3.0, '順', $font, 4.9, $muted, null, true);
        $this->textRenderer->drawMixedTextTopAligned($canvas, $colX['timing'], $colHeaderY + 3.0, 'タイミング', $font, 4.9, $muted, null, true);
        $this->textRenderer->drawMixedTextTopAligned($canvas, $colX['route'], $colHeaderY + 3.0, '発着・経路名(主体)', $font, 4.9, $muted, null, true);
        $this->textRenderer->drawMixedTextTopAligned($canvas, $colX['equip'], $colHeaderY + 3.0, '積載機材', $font, 4.9, $muted, null, true);
        $this->textRenderer->drawMixedTextTopAligned($canvas, $colX['notes'], $colHeaderY + 3.0, '注意点', $font, 4.9, $muted, null, true);

        $curY = $y + $headerH;
        if ($visibleRoutes->isEmpty()) {
            $this->textRenderer->drawMixedTextTopAligned($canvas, $x + 8.0, $curY + 4.0, '表示対象の移動経路はありません。', $font, 5.2, $muted);
        } else {
            $badgeR = $isCompact ? 3.5 : 4.1;
            $textOffsetY = $isCompact ? 2.6 : 3.6;

            foreach ($visibleRoutes as $route) {
                $rgb = $this->hexToRgb($route->color_hex ?: $route->directionEnum()->defaultColorHex());
                $canvas->circle($colX['step'] + 4.5, $curY + ($rowHeight / 2.0), $badgeR, $rgb, null, [], true);
                $this->textRenderer->drawMixedTextCentered(
                    $canvas,
                    $colX['step'] + 4.5,
                    $curY + ($rowHeight / 2.0),
                    (string) $route->step_number,
                    $font,
                    $isCompact ? 4.3 : 4.8,
                    [1.0, 1.0, 1.0],
                    null,
                    true
                );

                // タイミング
                $timingStr = trim($route->dayPhaseEnum()->shortLabel().' '.$this->formatTimeRange($route));
                $this->textRenderer->drawMixedTextTopAligned(
                    $canvas,
                    $colX['timing'],
                    $curY + $textOffsetY,
                    $this->textRenderer->truncateMixedText($canvas, $timingStr, $font, $rowFontSize, 59.0),
                    $font,
                    $rowFontSize,
                    $dark
                );

                // 発着・経路名(主体)
                $fromLabel = trim((string) ($route->fromPoint?->label ?? ''));
                $toLabel = trim((string) ($route->toPoint?->label ?? ''));
                $ftPrefix = ($fromLabel !== '' || $toLabel !== '')
                    ? ($fromLabel !== '' ? $fromLabel : '—').'→'.($toLabel !== '' ? $toLabel : '—').' '
                    : '';
                $opTag = trim((string) ($route->operator_label ?? '')) !== '' ? ' ['.trim((string) $route->operator_label).']' : '';
                $routeStr = $ftPrefix."[{$route->directionEnum()->shortLabel()}] {$route->title}{$opTag}";
                $this->textRenderer->drawMixedTextTopAligned(
                    $canvas,
                    $colX['route'],
                    $curY + $textOffsetY,
                    $this->textRenderer->truncateMixedText($canvas, $routeStr, $font, $rowFontSize, 100.0),
                    $font,
                    $rowFontSize,
                    $dark
                );

                // 積載機材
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
                    $curY + $textOffsetY,
                    $this->textRenderer->truncateMixedText($canvas, $equipStr, $font, $rowFontSize - 0.2, 77.0),
                    $font,
                    $rowFontSize - 0.2,
                    $muted
                );

                // 注意点（timing_note / notes）
                $noteStr = trim(implode(' / ', array_filter([
                    trim((string) ($route->timing_note ?? '')),
                    trim((string) ($route->notes ?? '')),
                ])));
                $this->textRenderer->drawMixedTextTopAligned(
                    $canvas,
                    $colX['notes'],
                    $curY + $textOffsetY,
                    $this->textRenderer->truncateMixedText($canvas, $noteStr !== '' ? $noteStr : '—', $font, $rowFontSize - 0.2, 59.0),
                    $font,
                    $rowFontSize - 0.2,
                    $muted
                );

                $curY += $rowHeight;
                $canvas->line($x + 4.0, $curY, $x + $w - 4.0, $curY, [0.91, 0.93, 0.96], 0.35);
            }
        }

        $footerText = $totalRoutes > $maxVisibleRows
            ? "全 {$totalRoutes} ステップ中 先頭 {$maxVisibleRows} 件を表示（実線:搬入 / 破線:搬出 / 点線:会場内移動）"
            : "全 {$totalRoutes} ステップ（実線:搬入 / 破線:搬出 / 点線:会場内移動）";
        $this->textRenderer->drawMixedTextTopAligned($canvas, $x + 6.0, $y + $h - 10.0, $footerText, $font, 4.7, $muted);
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
