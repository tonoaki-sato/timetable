<?php

namespace App\Services\SiteMapPdf;

use App\Enums\SiteMapShape;
use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use App\Services\SiteBaseMap\SiteBaseMapAssetStorage;
use Dompdf\Adapter\CPDF;
use Illuminate\Database\Eloquent\Collection;

class BaseMapVectorRenderer
{
    /**
     * パース済みSVG描画コマンド列のプロセス内キャッシュ
     *
     * @var array<string, array<int, array<string, mixed>>>
     */
    protected static array $parsedSvgCommandCache = [];

    public function __construct(
        protected SvgGeometryParser $svgParser,
        protected PdfMixedTextRenderer $textRenderer,
        protected SiteBaseMapAssetStorage $assetStorage,
    ) {}

    /**
     * 対象白地図SVGに食品衛生凡例（手洗い設備説明）が含まれているか判定
     */
    public function hasWaterSupplyLegend(SiteBaseMap $siteBaseMap): bool
    {
        $svgFullPath = $this->assetStorage->resolveFullPath((string) $siteBaseMap->svg_path);
        if ($svgFullPath === null || ! is_file($svgFullPath)) {
            return false;
        }

        $commands = $this->loadParsedSvgCommands($svgFullPath);
        if ($commands === null) {
            return false;
        }

        foreach ($commands as $cmd) {
            if ($cmd['type'] === 'text' && str_contains((string) $cmd['text'], '洗浄・手洗い用設備を示す。')) {
                return true;
            }
        }

        return false;
    }

    /**
     * 商店街ベースマップ凡例「手洗い設備設置 Nヵ所」の動的数値オーバーレイを描画
     *
     * @param  Collection<int, SiteMapPlacement>  $placements
     */
    public function drawWaterSupplyLegendCount(
        CPDF $canvas,
        string $font,
        Collection $placements,
    ): void {
        $labelColor = [0.118, 0.161, 0.231]; // #1e293b
        $waterCount = $placements->filter(
            static fn (SiteMapPlacement $p): bool => $p->presenter()->effectiveShape() === SiteMapShape::WaterSupply
        )->count();

        $canvas->filled_rectangle(82.0, 169.0, 100.0, 10.5, [1.0, 1.0, 1.0]);
        $this->textRenderer->drawMixedText($canvas, 84.30, 170.5, "手洗い設備設置　{$waterCount}ヵ所", $font, 7.8, $labelColor);
    }

    /**
     * SVG白地図ファイルから基本図形・破線・円・テキストをパースして描画
     */
    public function drawSvgBaseMap(
        CPDF $canvas,
        SiteBaseMap $siteBaseMap,
        ?string $font = null,
        ?string $fallbackFont = null,
        ?string $fallbackBoldFont = null,
    ): void {
        $svgFullPath = $this->assetStorage->resolveFullPath((string) $siteBaseMap->svg_path);
        if ($svgFullPath === null || ! is_file($svgFullPath)) {
            return;
        }

        $commands = $this->loadParsedSvgCommands($svgFullPath);
        if ($commands === null) {
            return;
        }

        foreach ($commands as $cmd) {
            $type = $cmd['type'];
            if ($type === 'rect') {
                if ($cmd['fill_rgb'] !== null) {
                    $canvas->filled_rectangle($cmd['x'], $cmd['y'], $cmd['w'], $cmd['h'], $cmd['fill_rgb']);
                }
                if ($cmd['stroke_rgb'] !== null) {
                    $canvas->rectangle($cmd['x'], $cmd['y'], $cmd['w'], $cmd['h'], $cmd['stroke_rgb'], $cmd['stroke_w'], $cmd['dash']);
                }
            } elseif ($type === 'circle') {
                if ($cmd['fill_rgb'] !== null) {
                    $canvas->circle($cmd['cx'], $cmd['cy'], $cmd['r'], $cmd['fill_rgb'], null, [], true);
                }
                if ($cmd['stroke_rgb'] !== null) {
                    $canvas->circle($cmd['cx'], $cmd['cy'], $cmd['r'], $cmd['stroke_rgb'], $cmd['stroke_w'], $cmd['dash'], false);
                }
            } elseif ($type === 'line') {
                $canvas->line($cmd['x1'], $cmd['y1'], $cmd['x2'], $cmd['y2'], $cmd['stroke_rgb'], $cmd['stroke_w'], $cmd['dash']);
            } elseif ($type === 'polygon' || $type === 'polyline') {
                $points = $cmd['points'];
                if ($type === 'polygon' && $cmd['fill_rgb'] !== null && count($points) >= 6) {
                    $canvas->polygon($points, $cmd['fill_rgb'], null, [], true);
                }
                if ($cmd['stroke_rgb'] !== null) {
                    for ($i = 0; $i < count($points) - 2; $i += 2) {
                        $canvas->line($points[$i], $points[$i + 1], $points[$i + 2], $points[$i + 3], $cmd['stroke_rgb'], $cmd['stroke_w'], $cmd['dash']);
                    }
                    if ($type === 'polygon' && count($points) >= 6) {
                        $last = count($points) - 2;
                        $canvas->line($points[$last], $points[$last + 1], $points[0], $points[1], $cmd['stroke_rgb'], $cmd['stroke_w'], $cmd['dash']);
                    }
                }
            } elseif ($type === 'path') {
                $poly = $cmd['points'];
                if ($cmd['fill_rgb'] !== null && count($poly) >= 6) {
                    $canvas->polygon($poly, $cmd['fill_rgb'], null, [], true);
                }
                if ($cmd['stroke_rgb'] !== null) {
                    for ($i = 0; $i < count($poly) - 2; $i += 2) {
                        $canvas->line($poly[$i], $poly[$i + 1], $poly[$i + 2], $poly[$i + 3], $cmd['stroke_rgb'], $cmd['stroke_w'], $cmd['dash']);
                    }
                }
            } elseif ($type === 'text' && $font !== null) {
                $this->drawSvgTextCommand($canvas, $cmd, $font, $fallbackFont, $fallbackBoldFont);
            }
        }
    }

    /**
     * SVGファイルのパース済み描画コマンド列をプロセス内キャッシュして返却
     *
     * @return array<int, array<string, mixed>>|null
     */
    protected function loadParsedSvgCommands(string $svgFullPath): ?array
    {
        clearstatcache(true, $svgFullPath);
        $mtime = (int) (filemtime($svgFullPath) ?: 0);
        $cacheKey = $svgFullPath.'|'.$mtime;
        if (isset(self::$parsedSvgCommandCache[$cacheKey])) {
            return self::$parsedSvgCommandCache[$cacheKey];
        }

        $xml = (string) file_get_contents($svgFullPath);
        if (trim($xml) === '') {
            return null;
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $prevErrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        if (! $loaded || ! $dom->documentElement instanceof \DOMElement) {
            return null;
        }

        $offsetX = 0.0;
        $offsetY = 0.0;
        $rawVb = trim($dom->documentElement->getAttribute('viewBox') ?: $dom->documentElement->getAttribute('viewbox'));
        $vbParts = preg_split('/[\s,]+/', $rawVb);
        if (is_array($vbParts) && count($vbParts) === 4) {
            $offsetX = (float) $vbParts[0];
            $offsetY = (float) $vbParts[1];
        }

        $commands = [];
        $this->collectSvgCommands(
            $commands,
            $dom->documentElement,
            'none',
            '#1e293b',
            0.5,
            [],
            $offsetX,
            $offsetY,
        );

        self::$parsedSvgCommandCache[$cacheKey] = $commands;

        return $commands;
    }

    /**
     * SVGノードツリーを再帰走査して基本ベクター図形・破線・テキストの描画コマンドを収集
     *
     * @param  array<int, array<string, mixed>>  $commands
     * @param  list<float>  $inheritedDash
     */
    protected function collectSvgCommands(
        array &$commands,
        \DOMElement $element,
        string $inheritedFill,
        string $inheritedStroke,
        float $inheritedStrokeWidth,
        array $inheritedDash,
        float $offsetX,
        float $offsetY,
    ): void {
        $tag = strtolower((string) ($element->localName ?: $element->nodeName));
        if (in_array($tag, ['defs', 'style', 'script', 'metadata', 'title', 'desc'], true)) {
            return;
        }

        $fillAttr = $element->hasAttribute('fill') ? trim($element->getAttribute('fill')) : $inheritedFill;
        $strokeAttr = $element->hasAttribute('stroke') ? trim($element->getAttribute('stroke')) : $inheritedStroke;
        $strokeW = $element->hasAttribute('stroke-width')
            ? max(0.1, (float) $element->getAttribute('stroke-width'))
            : $inheritedStrokeWidth;
        $dashStyle = $element->hasAttribute('stroke-dasharray')
            ? $this->parseStrokeDashArray($element->getAttribute('stroke-dasharray'))
            : $inheritedDash;

        $fillRgb = $this->svgParser->parseSvgColor($fillAttr);
        $strokeRgb = $this->svgParser->parseSvgColor($strokeAttr);

        if ($tag === 'rect') {
            $rx = (float) $element->getAttribute('x') - $offsetX;
            $ry = (float) $element->getAttribute('y') - $offsetY;
            $rw = (float) $element->getAttribute('width');
            $rh = (float) $element->getAttribute('height');
            if ($rw > 0 && $rh > 0 && ($fillRgb !== null || $strokeRgb !== null)) {
                $commands[] = [
                    'type' => 'rect',
                    'x' => $rx,
                    'y' => $ry,
                    'w' => $rw,
                    'h' => $rh,
                    'fill_rgb' => $fillRgb,
                    'stroke_rgb' => $strokeRgb,
                    'stroke_w' => $strokeW,
                    'dash' => $dashStyle,
                ];
            }
        } elseif ($tag === 'circle') {
            $cx = (float) $element->getAttribute('cx') - $offsetX;
            $cy = (float) $element->getAttribute('cy') - $offsetY;
            $r = (float) $element->getAttribute('r');
            if ($r > 0 && ($fillRgb !== null || $strokeRgb !== null)) {
                $commands[] = [
                    'type' => 'circle',
                    'cx' => $cx,
                    'cy' => $cy,
                    'r' => $r,
                    'fill_rgb' => $fillRgb,
                    'stroke_rgb' => $strokeRgb,
                    'stroke_w' => $strokeW,
                    'dash' => $dashStyle,
                ];
            }
        } elseif ($tag === 'line') {
            if ($strokeRgb !== null) {
                $commands[] = [
                    'type' => 'line',
                    'x1' => (float) $element->getAttribute('x1') - $offsetX,
                    'y1' => (float) $element->getAttribute('y1') - $offsetY,
                    'x2' => (float) $element->getAttribute('x2') - $offsetX,
                    'y2' => (float) $element->getAttribute('y2') - $offsetY,
                    'stroke_rgb' => $strokeRgb,
                    'stroke_w' => $strokeW,
                    'dash' => $dashStyle,
                ];
            }
        } elseif ($tag === 'polygon' || $tag === 'polyline') {
            $points = $this->svgParser->parseSvgPoints($element->getAttribute('points'), $offsetX, $offsetY);
            if (count($points) >= 4 && ($fillRgb !== null || $strokeRgb !== null)) {
                $commands[] = [
                    'type' => $tag,
                    'points' => $points,
                    'fill_rgb' => $fillRgb,
                    'stroke_rgb' => $strokeRgb,
                    'stroke_w' => $strokeW,
                    'dash' => $dashStyle,
                ];
            }
        } elseif ($tag === 'path') {
            $segments = $this->svgParser->parseSvgPathToSegments($element->getAttribute('d'));
            foreach ($segments as $poly) {
                if ($offsetX !== 0.0 || $offsetY !== 0.0) {
                    for ($i = 0; $i < count($poly); $i += 2) {
                        $poly[$i] -= $offsetX;
                        if (isset($poly[$i + 1])) {
                            $poly[$i + 1] -= $offsetY;
                        }
                    }
                }
                if ($fillRgb !== null || $strokeRgb !== null) {
                    $commands[] = [
                        'type' => 'path',
                        'points' => $poly,
                        'fill_rgb' => $fillRgb,
                        'stroke_rgb' => $strokeRgb,
                        'stroke_w' => $strokeW,
                        'dash' => $dashStyle,
                    ];
                }
            }
        } elseif ($tag === 'text') {
            $textCommand = $this->buildSvgTextCommand($element, $fillRgb, $offsetX, $offsetY);
            if ($textCommand !== null) {
                $commands[] = $textCommand;
            }
        }

        foreach ($element->childNodes as $child) {
            if ($child instanceof \DOMElement) {
                $this->collectSvgCommands(
                    $commands,
                    $child,
                    $fillAttr,
                    $strokeAttr,
                    $strokeW,
                    $dashStyle,
                    $offsetX,
                    $offsetY,
                );
            }
        }
    }

    /**
     * SVG `stroke-dasharray` 属性値を CPDF の破線パターン配列へ変換
     *
     * @return list<float>
     */
    protected function parseStrokeDashArray(string $rawDash): array
    {
        $trimmed = trim($rawDash);
        if ($trimmed === '' || strtolower($trimmed) === 'none') {
            return [];
        }

        if (preg_match_all('/\d+(?:\.\d+)?/', $trimmed, $matches) === false) {
            return [];
        }

        return array_values(array_map(
            static fn (string $v): float => max(0.2, (float) $v),
            $matches[0]
        ));
    }

    /**
     * SVG `<text>` 要素から描画コマンドを構築
     *
     * @param  array{float, float, float}|null  $fillRgb
     * @return array{
     *     type: 'text',
     *     text: string,
     *     tx: float,
     *     ty: float,
     *     font_size: float,
     *     is_bold: bool,
     *     color: array{float, float, float},
     *     anchor: string,
     *     rot_deg: float,
     *     rot_cx: float,
     *     rot_cy: float
     * }|null
     */
    protected function buildSvgTextCommand(
        \DOMElement $element,
        ?array $fillRgb,
        float $offsetX,
        float $offsetY,
    ): ?array {
        $text = trim((string) $element->textContent);
        if ($text === '') {
            return null;
        }

        $tx = (float) $element->getAttribute('x') - $offsetX;
        $ty = (float) $element->getAttribute('y') - $offsetY;

        $rawFontSize = trim($element->getAttribute('font-size'));
        $parsedSize = (float) preg_replace('/[^0-9.]/', '', $rawFontSize);
        $fontSize = $parsedSize > 0.0 ? max(4.0, $parsedSize) : 8.0;

        $weightAttr = strtolower(trim($element->getAttribute('font-weight')));
        $isBold = $weightAttr === 'bold' || (is_numeric($weightAttr) && (int) $weightAttr >= 700);
        $textColor = $fillRgb ?? [0.059, 0.090, 0.165];
        $anchor = strtolower(trim($element->getAttribute('text-anchor')));

        $rotDeg = 0.0;
        $rotCx = $tx;
        $rotCy = $ty;
        $transformAttr = trim($element->getAttribute('transform'));
        if ($transformAttr !== ''
            && preg_match('/rotate\(\s*([-\d.]+)(?:[\s,]+([-\d.]+)[\s,]+([-\d.]+))?\s*\)/', $transformAttr, $rotMatch) === 1
        ) {
            $rotDeg = (float) $rotMatch[1];
            if (isset($rotMatch[2], $rotMatch[3])) {
                $rotCx = (float) $rotMatch[2] - $offsetX;
                $rotCy = (float) $rotMatch[3] - $offsetY;
            }
        }

        return [
            'type' => 'text',
            'text' => $text,
            'tx' => $tx,
            'ty' => $ty,
            'font_size' => $fontSize,
            'is_bold' => $isBold,
            'color' => $textColor,
            'anchor' => $anchor,
            'rot_deg' => $rotDeg,
            'rot_cx' => $rotCx,
            'rot_cy' => $rotCy,
        ];
    }

    /**
     * SVGテキスト描画コマンドを回転・配置指定を含めて CPDF キャンバスへ描画
     *
     * @param  array{
     *     type: 'text',
     *     text: string,
     *     tx: float,
     *     ty: float,
     *     font_size: float,
     *     is_bold: bool,
     *     color: array{float, float, float},
     *     anchor: string,
     *     rot_deg: float,
     *     rot_cx: float,
     *     rot_cy: float
     * }  $cmd
     */
    protected function drawSvgTextCommand(
        CPDF $canvas,
        array $cmd,
        string $font,
        ?string $fallbackFont,
        ?string $fallbackBoldFont,
    ): void {
        $drawX = $cmd['tx'];
        if ($cmd['anchor'] === 'middle' || $cmd['anchor'] === 'end') {
            $measuredWidth = $this->textRenderer->measureMixedTextWidth(
                $canvas,
                $cmd['text'],
                $font,
                $cmd['font_size'],
                $fallbackFont,
                $cmd['is_bold'],
                $fallbackBoldFont,
            );
            $drawX -= $cmd['anchor'] === 'middle' ? $measuredWidth / 2.0 : $measuredWidth;
        }

        if ($cmd['rot_deg'] !== 0.0) {
            $canvas->save();
            $canvas->rotate($cmd['rot_deg'], $cmd['rot_cx'], $cmd['rot_cy']);
        }

        $this->textRenderer->drawMixedTextAtBaseline(
            $canvas,
            $drawX,
            $cmd['ty'],
            $cmd['text'],
            $font,
            $cmd['font_size'],
            $cmd['color'],
            $fallbackFont,
            $cmd['is_bold'],
            $fallbackBoldFont,
        );

        if ($cmd['rot_deg'] !== 0.0) {
            $canvas->restore();
        }
    }
}
