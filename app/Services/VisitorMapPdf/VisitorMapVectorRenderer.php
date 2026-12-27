<?php

namespace App\Services\VisitorMapPdf;

use App\Enums\VisitorMap\VisitorBaseMapSource;
use App\Enums\VisitorMap\VisitorFacilityKind;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use App\Models\VisitorMapFacility;
use App\Models\VisitorMapSpot;
use App\Services\SiteMapPdf\PdfMixedTextRenderer;
use App\Services\SiteMapPdf\SvgGeometryParser;
use App\Services\VisitorMap\VisitorMapAssetStorage;
use DOMDocument;
use DOMElement;
use Dompdf\Adapter\CPDF;
use Illuminate\Support\Collection;

class VisitorMapVectorRenderer
{
    public function __construct(
        protected SvgGeometryParser $svgParser,
        protected PdfMixedTextRenderer $textRenderer,
        protected VisitorMapPdfShapeHelper $shapeHelper,
        protected VisitorMapAssetStorage $assetStorage,
    ) {}

    /**
     * 指定面（north/south）のベースマップ・ピン・施設アイコンを指定矩形領域内へ高精細ベクター描画
     *
     * @param  array{x: float, y: float, width: float, height: float}  $mapRect
     * @param  Collection<int, VisitorMapSpot>  $spots
     * @param  Collection<int, VisitorMapFacility>  $facilities
     */
    public function renderMapArea(
        CPDF $canvas,
        string $font,
        VisitorMap $visitorMap,
        VisitorMapSection $section,
        array $mapRect,
        Collection $spots,
        Collection $facilities,
        ?string $fallbackFont = null,
        ?string $fallbackBoldFont = null,
    ): void {
        $ox = (float) $mapRect['x'];
        $oy = (float) $mapRect['y'];
        $targetW = (float) $mapRect['width'];
        $targetH = (float) $mapRect['height'];

        $vb = $visitorMap->getViewboxRect();
        $scaleX = $targetW / max(1.0, $vb['width']);
        $scaleY = $targetH / max(1.0, $vb['height']);
        $uniformScale = min($scaleX, $scaleY);

        // 1. ベースマップ描画（内蔵SVG / カスタムアップロードSVG / カスタムPNG・JPEG）
        $this->renderBaseMapLayer($canvas, $font, $visitorMap, $section, $ox, $oy, $targetW, $targetH, $fallbackFont, $fallbackBoldFont);

        // 2. 引き出し線・スポット番号丸ピン・ラベル描画
        foreach ($spots as $spot) {
            if (! $spot->show_on_map || $spot->pin_x === null || $spot->pin_y === null) {
                continue;
            }

            $px = $ox + (((float) $spot->pin_x - $vb['minX']) * $scaleX);
            $py = $oy + (((float) $spot->pin_y - $vb['minY']) * $scaleY);

            $colorHex = $spot->is_cancelled ? '#94A3B8' : ($spot->category?->color_hex ?? '#D9532F');
            $pinRgb = $this->svgParser->hexToRgb($colorHex);
            $white = [1.0, 1.0, 1.0];

            $pinRadius = max(7.5, min(14.5, 13.5 * $uniformScale));

            if ($spot->show_leader_line && $spot->label_x !== null && $spot->label_y !== null) {
                $lx = $ox + (((float) $spot->label_x - $vb['minX']) * $scaleX);
                $ly = $oy + (((float) $spot->label_y - $vb['minY']) * $scaleY);
                $canvas->line($px, $py, $lx, $ly, $pinRgb, 0.85);

                $label = $spot->presenter()->effectiveLabel();
                if ($label !== '') {
                    $labelText = $this->textRenderer->truncateMixedText($canvas, $label, $font, 6.2, 86.0, $fallbackFont, '…', true, $fallbackBoldFont);
                    $measuredLabelW = $this->textRenderer->measureMixedTextWidth($canvas, $labelText, $font, 6.2, $fallbackFont, true, $fallbackBoldFont);
                    $labelW = max(32.0, $measuredLabelW + 8.0);
                    $this->shapeHelper->drawRoundedRect($canvas, $lx - $labelW / 2.0, $ly - 6.0, $labelW, 12.0, 3.0, $white, $pinRgb, 0.7);
                    $this->textRenderer->drawMixedTextCentered($canvas, $lx, $ly, $labelText, $font, 6.2, $pinRgb, $fallbackFont, true, $fallbackBoldFont);
                }
            }

            // ピン本体（白縁取り＋カテゴリ塗り円＋太字番号）
            $canvas->circle($px, $py, $pinRadius + 1.2, $white, null, [], true);
            $canvas->circle($px, $py, $pinRadius, $pinRgb, null, [], true);

            $numText = (string) $spot->pin_number;
            $fontSize = $spot->pin_number >= 10 ? ($pinRadius * 0.92) : ($pinRadius * 1.02);
            $textW = $canvas->get_text_width($numText, 'Helvetica-Bold', $fontSize);
            $numBaseline = $canvas->get_font_baseline('Helvetica-Bold', $fontSize);
            $numY = $py + ($fontSize * 0.718 / 2.0) - $numBaseline;
            $canvas->text($px - $textW / 2.0, $numY, $numText, 'Helvetica-Bold', $fontSize, $white);
        }

        // 3. 施設アイコン（本陣・トイレ・授乳室・救護所など／水道は対象外）
        foreach ($facilities as $facility) {
            $kind = $facility->facility_kind ?? VisitorFacilityKind::Toilet;
            $fx = $ox + (((float) $facility->pos_x - $vb['minX']) * $scaleX);
            $fy = $oy + (((float) $facility->pos_y - $vb['minY']) * $scaleY);
            $badge = $kind->shortBadge();
            $bgRgb = $this->svgParser->hexToRgb((string) ($facility->color_hex ?: $kind->defaultColor()));
            $badgeScale = max(0.7, (float) $facility->scale) * $uniformScale;

            $w = max(20.0, (mb_strlen($badge, 'UTF-8') >= 2 ? 32.0 : 24.0) * $badgeScale);
            $h = max(16.0, 24.0 * $badgeScale);
            $rx = max(2.5, 5.0 * $badgeScale);

            $this->shapeHelper->drawRoundedRect($canvas, $fx - $w / 2.0 - 1.2, $fy - $h / 2.0 - 1.2, $w + 2.4, $h + 2.4, $rx + 0.8, [1.0, 1.0, 1.0], null, 0.0);
            $this->shapeHelper->drawRoundedRect($canvas, $fx - $w / 2.0, $fy - $h / 2.0, $w, $h, $rx, $bgRgb, null, 0.0);

            $fontSize = max(6.8, (mb_strlen($badge, 'UTF-8') >= 2 ? 9.6 : 11.2) * $badgeScale);
            $measuredBadgeW = $this->textRenderer->measureMixedTextWidth($canvas, $badge, $font, $fontSize, $fallbackFont, true, $fallbackBoldFont);
            if ($measuredBadgeW > $w - 3.0 && $measuredBadgeW > 0.0) {
                $fontSize = max(5.8, $fontSize * (($w - 3.0) / $measuredBadgeW));
            }
            $this->textRenderer->drawMixedTextCentered($canvas, $fx, $fy, $badge, $font, $fontSize, [1.0, 1.0, 1.0], $fallbackFont, true, $fallbackBoldFont);
        }
    }

    /**
     * 左上マスコット（SVGファイルまたはアップロードPNG/JPEG）を指定矩形内へ描画
     *
     * @param  array{x: float, y: float, width: float, height: float}  $rect
     */
    public function renderMascotInBox(
        CPDF $canvas,
        string $font,
        VisitorMap $visitorMap,
        VisitorMapSection $section,
        array $rect,
        ?string $fallbackFont = null,
        ?string $fallbackBoldFont = null,
    ): void {
        $customPath = $section === VisitorMapSection::North
            ? $visitorMap->north_emblem_path
            : $visitorMap->south_emblem_path;

        $relativePath = ! empty($customPath)
            ? $customPath
            : ($section === VisitorMapSection::North
                ? 'maps/visitor/mascots/shukuba_chan.svg'
                : 'maps/visitor/mascots/shukuba_kun.svg');

        $fullPath = $this->assetStorage->resolveFullPath($relativePath);
        if ($fullPath === null || ! is_file($fullPath)) {
            return;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        if ($ext === 'svg') {
            $this->renderSvgFileToRect($canvas, $font, $fullPath, $rect['x'], $rect['y'], $rect['width'], $rect['height'], $fallbackFont, $fallbackBoldFont);

            return;
        }

        $canvas->image($fullPath, $rect['x'], $rect['y'], $rect['width'], $rect['height']);
    }

    protected function renderBaseMapLayer(
        CPDF $canvas,
        string $font,
        VisitorMap $visitorMap,
        VisitorMapSection $section,
        float $ox,
        float $oy,
        float $w,
        float $h,
        ?string $fallbackFont = null,
        ?string $fallbackBoldFont = null,
    ): void {
        if ($visitorMap->base_map_source === VisitorBaseMapSource::CustomUpload) {
            $path = $section === VisitorMapSection::South && ! empty($visitorMap->custom_south_base_map_path)
                ? $visitorMap->custom_south_base_map_path
                : $visitorMap->custom_base_map_path;
            $mime = $section === VisitorMapSection::South && ! empty($visitorMap->custom_south_base_map_path)
                ? (string) $visitorMap->custom_south_base_map_mime
                : (string) $visitorMap->custom_base_map_mime;

            if (! empty($path)) {
                $fullPath = $this->assetStorage->resolveFullPath($path);
                if ($fullPath !== null && is_file($fullPath)) {
                    if (str_contains($mime, 'svg') || str_ends_with(strtolower($path), '.svg')) {
                        $this->renderSvgFileToRect($canvas, $font, $fullPath, $ox, $oy, $w, $h, $fallbackFont, $fallbackBoldFont);
                    } else {
                        $canvas->image($fullPath, $ox, $oy, $w, $h);
                    }

                    return;
                }
            }
        }

        $builtinPath = public_path(
            $section === VisitorMapSection::South
                ? 'maps/visitor/hodogaya_shukuba_south.svg'
                : 'maps/visitor/hodogaya_shukuba_north.svg'
        );

        if (is_file($builtinPath)) {
            $this->renderSvgFileToRect($canvas, $font, $builtinPath, $ox, $oy, $w, $h, $fallbackFont, $fallbackBoldFont);
        }
    }

    /**
     * SVGファイルをパースし、指定矩形へスケール変換してベクター描画
     */
    protected function renderSvgFileToRect(
        CPDF $canvas,
        string $font,
        string $svgFullPath,
        float $targetX,
        float $targetY,
        float $targetW,
        float $targetH,
        ?string $fallbackFont = null,
        ?string $fallbackBoldFont = null,
    ): void {
        $xml = (string) file_get_contents($svgFullPath);
        if (trim($xml) === '') {
            return;
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->documentElement;
        if (! $loaded || ! $root instanceof DOMElement) {
            return;
        }

        $minX = 0.0;
        $minY = 0.0;
        $vbW = 960.0;
        $vbH = 330.0;
        $rawVb = trim($root->getAttribute('viewBox') ?: $root->getAttribute('viewbox'));
        $parts = preg_split('/[\s,]+/', $rawVb);
        if (is_array($parts) && count($parts) === 4) {
            $minX = (float) $parts[0];
            $minY = (float) $parts[1];
            $vbW = max(1.0, (float) $parts[2]);
            $vbH = max(1.0, (float) $parts[3]);
        }

        $sx = $targetW / $vbW;
        $sy = $targetH / $vbH;
        $matrix = [$sx, 0.0, 0.0, $sy, $targetX - $minX * $sx, $targetY - $minY * $sy];

        $this->renderSvgChildren($canvas, $font, $root, $matrix, $fallbackFont, $fallbackBoldFont);
    }

    /**
     * @param  array{float, float, float, float, float, float}  $matrix  [a, b, c, d, e, f] 2Dアフィン変換
     */
    protected function renderSvgChildren(
        CPDF $canvas,
        string $font,
        DOMElement $parent,
        array $matrix,
        ?string $fallbackFont = null,
        ?string $fallbackBoldFont = null,
    ): void {
        foreach ($parent->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower((string) ($child->localName ?: $child->nodeName));
            $localMatrix = $this->multiplyMatrices($matrix, $this->parseTransform($child->getAttribute('transform')));

            if ($tag === 'g') {
                $this->renderSvgChildren($canvas, $font, $child, $localMatrix, $fallbackFont, $fallbackBoldFont);

                continue;
            }

            $fill = $this->svgParser->parseSvgColor($child->getAttribute('fill') ?: null);
            $stroke = $this->svgParser->parseSvgColor($child->getAttribute('stroke') ?: null);
            $scale = $this->approxScale($localMatrix);
            $strokeWidth = max(0.3, (float) ($child->getAttribute('stroke-width') ?: 0.8)) * $scale;
            $dashAttr = trim($child->getAttribute('stroke-dasharray'));
            $dashStyle = $dashAttr !== ''
                ? array_values(array_map(fn (string $v): float => max(0.6, (float) $v * $scale), preg_split('/[\s,]+/', $dashAttr) ?: [6, 4]))
                : [];

            if ($tag === 'rect') {
                $x = (float) $child->getAttribute('x');
                $y = (float) $child->getAttribute('y');
                $w = (float) $child->getAttribute('width');
                $h = (float) $child->getAttribute('height');
                $rawRx = (float) ($child->getAttribute('rx') ?: 0.0);
                $rawRy = (float) ($child->getAttribute('ry') ?: 0.0);
                $rx = $rawRx > 0.0 ? $rawRx : $rawRy;
                $ry = $rawRy > 0.0 ? $rawRy : $rawRx;
                $pts = $this->shapeHelper->roundedRectPoints($x, $y, $w, $h, $rx, $ry, $localMatrix, 5);
                if ($fill !== null) {
                    $canvas->polygon($pts, $fill, null, [], true);
                }
                if ($stroke !== null) {
                    $canvas->polygon($pts, $stroke, $strokeWidth, $dashStyle, false);
                }
            } elseif ($tag === 'circle' || $tag === 'ellipse') {
                $cx = (float) $child->getAttribute('cx');
                $cy = (float) $child->getAttribute('cy');
                $rx = $tag === 'circle' ? (float) $child->getAttribute('r') : (float) $child->getAttribute('rx');
                $ry = $tag === 'circle' ? $rx : (float) $child->getAttribute('ry');
                if ($rx > 0 && $ry > 0) {
                    $pts = $this->ellipseToPolygon($localMatrix, $cx, $cy, $rx, $ry, 24);
                    if ($fill !== null) {
                        $canvas->polygon($pts, $fill, null, [], true);
                    }
                    if ($stroke !== null) {
                        $canvas->polygon($this->shapeHelper->closePolygonPoints($pts), $stroke, $strokeWidth, $dashStyle, false);
                    }
                }
            } elseif ($tag === 'polygon') {
                $rawPts = $this->svgParser->parseSvgPoints($child->getAttribute('points'), 0.0, 0.0);
                if (count($rawPts) >= 6) {
                    $pts = [];
                    for ($i = 0; $i + 1 < count($rawPts); $i += 2) {
                        $t = $this->applyMatrix($localMatrix, $rawPts[$i], $rawPts[$i + 1]);
                        $pts[] = $t[0];
                        $pts[] = $t[1];
                    }
                    if ($fill !== null) {
                        $canvas->polygon($pts, $fill, null, [], true);
                    }
                    if ($stroke !== null) {
                        $canvas->polygon($this->shapeHelper->closePolygonPoints($pts), $stroke, $strokeWidth, $dashStyle, false);
                    }
                }
            } elseif ($tag === 'line' && $stroke !== null) {
                [$x1, $y1] = $this->applyMatrix($localMatrix, (float) $child->getAttribute('x1'), (float) $child->getAttribute('y1'));
                [$x2, $y2] = $this->applyMatrix($localMatrix, (float) $child->getAttribute('x2'), (float) $child->getAttribute('y2'));
                $canvas->line($x1, $y1, $x2, $y2, $stroke, $strokeWidth, $dashStyle);
            } elseif ($tag === 'path') {
                $cap = strtolower(trim($child->getAttribute('stroke-linecap'))) === 'round' ? 'round' : 'butt';
                $segments = $this->parseQuadraticSvgPath($child->getAttribute('d'));
                foreach ($segments as $seg) {
                    if (count($seg) < 4) {
                        continue;
                    }
                    $pts = [];
                    for ($i = 0; $i + 1 < count($seg); $i += 2) {
                        $t = $this->applyMatrix($localMatrix, $seg[$i], $seg[$i + 1]);
                        $pts[] = $t[0];
                        $pts[] = $t[1];
                    }
                    if ($fill !== null && count($pts) >= 6) {
                        $canvas->polygon($pts, $fill, null, [], true);
                    }
                    if ($stroke !== null) {
                        for ($i = 0; $i + 3 < count($pts); $i += 2) {
                            $canvas->line($pts[$i], $pts[$i + 1], $pts[$i + 2], $pts[$i + 3], $stroke, $strokeWidth, $dashStyle, $cap);
                        }
                    }
                }
            } elseif ($tag === 'text') {
                $txt = trim($child->textContent);
                if ($txt !== '') {
                    $tx = (float) ($child->getAttribute('x') ?: 0.0);
                    $ty = (float) ($child->getAttribute('y') ?: 0.0);
                    $rawSize = max(5.0, (float) ($child->getAttribute('font-size') ?: 11.0));
                    $fontSize = max(4.2, $rawSize * $scale);
                    $weightAttr = strtolower(trim($child->getAttribute('font-weight')));
                    $isBold = $weightAttr === 'bold' || (is_numeric($weightAttr) && (int) $weightAttr >= 700);
                    [$px, $py] = $this->applyMatrix($localMatrix, $tx, $ty);
                    $txtColor = $fill ?? [0.22, 0.25, 0.30];
                    $anchor = strtolower(trim($child->getAttribute('text-anchor')));
                    if ($anchor === 'middle') {
                        $approxW = $this->textRenderer->measureMixedTextWidth($canvas, $txt, $font, $fontSize, $fallbackFont, $isBold, $fallbackBoldFont);
                        $px -= $approxW / 2.0;
                    } elseif ($anchor === 'end') {
                        $approxW = $this->textRenderer->measureMixedTextWidth($canvas, $txt, $font, $fontSize, $fallbackFont, $isBold, $fallbackBoldFont);
                        $px -= $approxW;
                    }
                    $this->textRenderer->drawMixedTextAtBaseline($canvas, $px, $py, $txt, $font, $fontSize, $txtColor, $fallbackFont, $isBold, $fallbackBoldFont);
                }
            }
        }
    }

    /**
     * M / L / Q / A(簡易) / Z コマンドをポリラインへ展開
     *
     * @return list<list<float>>
     */
    protected function parseQuadraticSvgPath(string $d): array
    {
        $tokens = [];
        if (preg_match_all('/[MLQZAmqzl]|-?\d+(?:\.\d+)?/', $d, $matches)) {
            $tokens = $matches[0];
        }

        $segments = [];
        $current = [];
        $cmd = '';
        $curX = 0.0;
        $curY = 0.0;
        $i = 0;
        $len = count($tokens);

        while ($i < $len) {
            $tok = $tokens[$i];
            if (ctype_alpha($tok)) {
                $cmd = strtoupper($tok);
                $i++;
                if ($cmd === 'Z') {
                    if (count($current) >= 4) {
                        $current[] = $current[0];
                        $current[] = $current[1];
                        $segments[] = $current;
                    }
                    $current = [];
                }

                continue;
            }

            if ($cmd === 'M' && $i + 1 < $len) {
                if (count($current) >= 4) {
                    $segments[] = $current;
                }
                $curX = (float) $tokens[$i];
                $curY = (float) $tokens[$i + 1];
                $current = [$curX, $curY];
                $cmd = 'L';
                $i += 2;
            } elseif ($cmd === 'L' && $i + 1 < $len) {
                $curX = (float) $tokens[$i];
                $curY = (float) $tokens[$i + 1];
                $current[] = $curX;
                $current[] = $curY;
                $i += 2;
            } elseif ($cmd === 'Q' && $i + 3 < $len) {
                $qx = (float) $tokens[$i];
                $qy = (float) $tokens[$i + 1];
                $ex = (float) $tokens[$i + 2];
                $ey = (float) $tokens[$i + 3];
                for ($step = 1; $step <= 8; $step++) {
                    $t = $step / 8.0;
                    $inv = 1.0 - $t;
                    $px = $inv * $inv * $curX + 2.0 * $inv * $t * $qx + $t * $t * $ex;
                    $py = $inv * $inv * $curY + 2.0 * $inv * $t * $qy + $t * $t * $ey;
                    $current[] = $px;
                    $current[] = $py;
                }
                $curX = $ex;
                $curY = $ey;
                $i += 4;
            } elseif ($cmd === 'A' && $i + 6 < $len) {
                $ex = (float) $tokens[$i + 5];
                $ey = (float) $tokens[$i + 6];
                $midX = ($curX + $ex) / 2.0;
                $midY = max($curY, $ey) + abs($ex - $curX) * 0.45;
                for ($step = 1; $step <= 8; $step++) {
                    $t = $step / 8.0;
                    $inv = 1.0 - $t;
                    $current[] = $inv * $inv * $curX + 2.0 * $inv * $t * $midX + $t * $t * $ex;
                    $current[] = $inv * $inv * $curY + 2.0 * $inv * $t * $midY + $t * $t * $ey;
                }
                $curX = $ex;
                $curY = $ey;
                $i += 7;
            } else {
                $i++;
            }
        }

        if (count($current) >= 4) {
            $segments[] = $current;
        }

        return $segments;
    }

    /**
     * @param  array{float, float, float, float, float, float}  $m
     * @return list<float>
     */
    protected function ellipseToPolygon(array $m, float $cx, float $cy, float $rx, float $ry, int $steps): array
    {
        $pts = [];
        for ($i = 0; $i < $steps; $i++) {
            $ang = 2.0 * M_PI * ($i / $steps);
            $t = $this->applyMatrix($m, $cx + $rx * cos($ang), $cy + $ry * sin($ang));
            $pts[] = $t[0];
            $pts[] = $t[1];
        }

        return $this->shapeHelper->closePolygonPoints($pts);
    }

    /**
     * @return array{float, float, float, float, float, float}
     */
    protected function parseTransform(string $attr): array
    {
        $m = [1.0, 0.0, 0.0, 1.0, 0.0, 0.0];
        if (trim($attr) === '') {
            return $m;
        }

        if (preg_match_all('/(translate|scale|rotate)\s*\(([^)]*)\)/i', $attr, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $fn = strtolower($match[1]);
                $args = array_values(array_map('floatval', preg_split('/[\s,]+/', trim($match[2])) ?: []));
                if ($fn === 'translate') {
                    $tx = $args[0] ?? 0.0;
                    $ty = $args[1] ?? 0.0;
                    $m = $this->multiplyMatrices($m, [1.0, 0.0, 0.0, 1.0, $tx, $ty]);
                } elseif ($fn === 'scale') {
                    $sx = $args[0] ?? 1.0;
                    $sy = $args[1] ?? $sx;
                    $m = $this->multiplyMatrices($m, [$sx, 0.0, 0.0, $sy, 0.0, 0.0]);
                } elseif ($fn === 'rotate') {
                    $deg = $args[0] ?? 0.0;
                    $cx = $args[1] ?? 0.0;
                    $cy = $args[2] ?? 0.0;
                    $rad = deg2rad($deg);
                    $cos = cos($rad);
                    $sin = sin($rad);
                    if ($cx !== 0.0 || $cy !== 0.0) {
                        $m = $this->multiplyMatrices($m, [1.0, 0.0, 0.0, 1.0, $cx, $cy]);
                        $m = $this->multiplyMatrices($m, [$cos, $sin, -$sin, $cos, 0.0, 0.0]);
                        $m = $this->multiplyMatrices($m, [1.0, 0.0, 0.0, 1.0, -$cx, -$cy]);
                    } else {
                        $m = $this->multiplyMatrices($m, [$cos, $sin, -$sin, $cos, 0.0, 0.0]);
                    }
                }
            }
        }

        return $m;
    }

    /**
     * @param  array{float, float, float, float, float, float}  $m1
     * @param  array{float, float, float, float, float, float}  $m2
     * @return array{float, float, float, float, float, float}
     */
    protected function multiplyMatrices(array $m1, array $m2): array
    {
        return [
            $m1[0] * $m2[0] + $m1[2] * $m2[1],
            $m1[1] * $m2[0] + $m1[3] * $m2[1],
            $m1[0] * $m2[2] + $m1[2] * $m2[3],
            $m1[1] * $m2[2] + $m1[3] * $m2[3],
            $m1[0] * $m2[4] + $m1[2] * $m2[5] + $m1[4],
            $m1[1] * $m2[4] + $m1[3] * $m2[5] + $m1[5],
        ];
    }

    /**
     * @param  array{float, float, float, float, float, float}  $m
     * @return array{float, float}
     */
    protected function applyMatrix(array $m, float $x, float $y): array
    {
        return [
            $m[0] * $x + $m[2] * $y + $m[4],
            $m[1] * $x + $m[3] * $y + $m[5],
        ];
    }

    /**
     * @param  array{float, float, float, float, float, float}  $m
     */
    protected function approxScale(array $m): float
    {
        $sx = hypot($m[0], $m[1]);
        $sy = hypot($m[2], $m[3]);

        return max(0.1, ($sx + $sy) / 2.0);
    }
}
