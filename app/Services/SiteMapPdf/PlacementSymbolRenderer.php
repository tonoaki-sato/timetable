<?php

namespace App\Services\SiteMapPdf;

use App\Models\SiteMapIconDefinition;
use App\Models\SiteMapPlacement;
use Dompdf\Adapter\CPDF;
use Illuminate\Support\Collection as SupportCollection;

class PlacementSymbolRenderer
{
    public function __construct(
        protected SvgGeometryParser $svgParser,
        protected PdfMixedTextRenderer $textRenderer,
    ) {}

    /**
     * 給水設備の半径20m（138pt）衛生チェック円・円弧を描画
     */
    public function drawWaterHygieneCircle(CPDF $canvas, SiteMapPlacement $placement): void
    {
        $cx = (float) $placement->pos_x + (float) $placement->width / 2;
        $cy = (float) $placement->pos_y + (float) $placement->height / 2;
        $radius = 138.0;
        $blue = $this->svgParser->colorThemeToRgb('blue');

        $startDeg = (int) $placement->arc_start_angle;
        $endDeg = (int) $placement->arc_end_angle;
        if ($endDeg <= $startDeg) {
            $endDeg = $startDeg + 360;
        }

        $steps = max(36, (int) (($endDeg - $startDeg) / 4));
        $stepDeg = ($endDeg - $startDeg) / $steps;

        for ($i = 0; $i < $steps; $i++) {
            // 2本に1本を描画して破線表現
            if ($i % 2 === 1) {
                continue;
            }
            $a1 = deg2rad($startDeg + $i * $stepDeg - 90);
            $a2 = deg2rad($startDeg + ($i + 1) * $stepDeg - 90);
            $x1 = $cx + $radius * cos($a1);
            $y1 = $cy + $radius * sin($a1);
            $x2 = $cx + $radius * cos($a2);
            $y2 = $cy + $radius * sin($a2);
            $canvas->line($x1, $y1, $x2, $y2, $blue, 0.45);
        }
    }

    /**
     * 配置オブジェクトをCADベクター図形または画像シンボルとして描画
     *
     * @param  SupportCollection<string, SiteMapIconDefinition>|null  $iconDefs
     */
    public function drawPlacementNode(
        CPDF $canvas,
        string $font,
        SiteMapPlacement $placement,
        ?SupportCollection $iconDefs = null
    ): void {
        $x = (float) $placement->pos_x;
        $y = (float) $placement->pos_y;
        $w = (float) $placement->width;
        $h = (float) $placement->height;
        $rot = (int) $placement->rotation;
        $rgb = $this->svgParser->colorThemeToRgb((string) $placement->color_theme);

        $canvas->save();
        if ($rot !== 0) {
            $cx = $x + $w / 2;
            $cy = $y + $h / 2;
            $canvas->rotate($rot, $cx, $cy);
        }

        $shape = $placement->shape_type;
        $iconDef = $iconDefs?->get($shape);

        if ($iconDef && $iconDef->render_style === 'image' && $iconDef->icon_asset_path) {
            $fullPath = public_path($iconDef->icon_asset_path);
            if (file_exists($fullPath)) {
                $canvas->image($fullPath, $x, $y, $w, $h);
            } else {
                $canvas->rectangle($x, $y, $w, $h, $rgb, 0.5);
            }
            if (! empty(trim($placement->display_text))) {
                $this->textRenderer->drawCenteredTextWithMask($canvas, $font, $placement, $x, $y, $w, $h, $rgb);
            }
        } elseif ($shape === 'water_supply') {
            $this->drawWaterSupplySymbol($canvas, $x, $y, $w, $h);
        } elseif ($shape === 'toilet_paid') {
            $this->drawToiletSymbol($canvas, $x, $y, $w, $h, true);
        } elseif ($shape === 'toilet_free') {
            $this->drawToiletSymbol($canvas, $x, $y, $w, $h, false);
        } elseif ($shape === 'nursing_room') {
            $this->drawNursingRoomSymbol($canvas, $x, $y, $w, $h);
        } elseif ($shape === 'area_note') {
            $this->drawAreaNoteSymbol($canvas, $font, $placement, $x, $y, $w, $h, $rgb);
        } elseif ($shape === 'free_area') {
            $this->drawHatchRect($canvas, $x, $y, $w, $h, $rgb, 0.42);
            $this->textRenderer->drawCenteredTextWithMask($canvas, $font, $placement, $x, $y, $w, $h, $rgb);
        } elseif ($shape === 'kitchen_car') {
            $this->drawKitchenCarSymbol($canvas, $x, $y, $w, $h, $rgb);
            $this->textRenderer->drawCenteredTextWithMask($canvas, $font, $placement, $x, $y, $w, $h, $rgb);
        } else {
            // CADテント・ブース (外枠 + 45°ハッチング + 四隅支柱 + 寄棟屋根稜線 + 白抜きマスク文字)
            $this->drawCadTentSymbol($canvas, $x, $y, $w, $h, $rgb);
            $this->textRenderer->drawCenteredTextWithMask($canvas, $font, $placement, $x, $y, $w, $h, $rgb);
        }

        $canvas->restore();
    }

    /**
     * CADテント・ブース記号（外枠 + 斜めハッチング + 四隅支柱 + 寄棟屋根稜線）
     *
     * @param  array{float, float, float}  $rgb
     */
    protected function drawCadTentSymbol(CPDF $canvas, float $x, float $y, float $w, float $h, array $rgb): void
    {
        // 1. 45°斜めハッチング (細線)
        $this->drawDiagonalHatching($canvas, $x, $y, $w, $h, $rgb, 3.2, 0.12);

        // 2. 外枠 (0.84pt)
        $canvas->rectangle($x, $y, $w, $h, $rgb, 0.84);

        // 3. 寄棟屋根の稜線 (コーナーから内側へ)
        $inset = min($w, $h) * 0.25;
        $x1 = $x + $inset;
        $y1 = $y + $inset;
        $x2 = $x + $w - $inset;
        $y2 = $y + $h - $inset;
        $canvas->line($x, $y, $x1, $y1, $rgb, 0.35);
        $canvas->line($x + $w, $y, $x2, $y1, $rgb, 0.35);
        $canvas->line($x, $y + $h, $x1, $y2, $rgb, 0.35);
        $canvas->line($x + $w, $y + $h, $x2, $y2, $rgb, 0.35);
        if ($w > $h * 1.15) {
            $canvas->line($x1, $y + $h / 2, $x2, $y + $h / 2, $rgb, 0.35);
        } elseif ($h > $w * 1.15) {
            $canvas->line($x + $w / 2, $y1, $x + $w / 2, $y2, $rgb, 0.35);
        } else {
            $canvas->line($x, $y, $x + $w, $y + $h, $rgb, 0.25);
            $canvas->line($x + $w, $y, $x, $y + $h, $rgb, 0.25);
        }

        // 4. 四隅の支柱ドット
        $p = 0.7;
        foreach ([[$x, $y], [$x + $w - $p, $y], [$x, $y + $h - $p], [$x + $w - $p, $y + $h - $p]] as [$px, $py]) {
            $canvas->filled_rectangle($px, $py, $p, $p, $rgb);
        }
    }

    /**
     * キッチンカー・車両記号
     *
     * @param  array{float, float, float}  $rgb
     */
    protected function drawKitchenCarSymbol(CPDF $canvas, float $x, float $y, float $w, float $h, array $rgb): void
    {
        $canvas->filled_rectangle($x, $y, $w, $h, [1.0, 1.0, 1.0]);
        $canvas->rectangle($x, $y, $w, $h, $rgb, 0.90);
        // 運転席側の二重線装飾
        $cabX = $x + $w * 0.18;
        $canvas->line($cabX, $y, $cabX, $y + $h, $rgb, 0.45);
    }

    /**
     * フリーエリア（斜線ハッチング枠）
     *
     * @param  array{float, float, float}  $rgb
     */
    protected function drawHatchRect(CPDF $canvas, float $x, float $y, float $w, float $h, array $rgb, float $strokeW): void
    {
        $this->drawDiagonalHatching($canvas, $x, $y, $w, $h, $rgb, 4.0, 0.14);
        $canvas->rectangle($x, $y, $w, $h, $rgb, $strokeW);
    }

    /**
     * 洗浄・手洗い用設備記号（青色二重四角＋十字）
     */
    protected function drawWaterSupplySymbol(CPDF $canvas, float $x, float $y, float $w, float $h): void
    {
        $blue = $this->svgParser->colorThemeToRgb('blue');
        $canvas->filled_rectangle($x, $y, $w, $h, [1.0, 1.0, 1.0]);
        $canvas->rectangle($x, $y, $w, $h, $blue, 0.55);
        $canvas->rectangle($x + 1.1, $y + 1.1, max(1, $w - 2.2), max(1, $h - 2.2), $blue, 0.40);
        $canvas->line($x + $w / 2, $y + 1.1, $x + $w / 2, $y + $h - 1.1, $blue, 0.40);
        $canvas->line($x + 1.1, $y + $h / 2, $x + $w - 1.1, $y + $h / 2, $blue, 0.40);
    }

    /**
     * 100円トイレ / トイレ（無料）ベクターシンボル描画
     */
    protected function drawToiletSymbol(CPDF $canvas, float $x, float $y, float $w, float $h, bool $isPaid): void
    {
        $size = min($w, $h);
        $ox = $x + ($w - $size) / 2;
        $oy = $y + ($h - $size) / 2;
        $scale = $size / 100.0;

        $white = [1.0, 1.0, 1.0];
        $slateBlue = [0.220, 0.353, 0.486]; // #385a7c
        $femaleRed = [0.769, 0.145, 0.145]; // #c42525
        $maleNavy = [0.141, 0.125, 0.408];  // #242068
        $black = [0.067, 0.067, 0.067];     // #111111

        $cx = $ox + 50.0 * $scale;
        $cy = $oy + 50.0 * $scale;
        $canvas->circle($cx, $cy, 46.5 * $scale, $white, null, [], true);
        $canvas->circle($cx, $cy, 46.5 * $scale, $slateBlue, 4.2 * $scale, [], false);

        $pScale = $isPaid ? 1.0 : 1.32;
        $pCenterY = $isPaid ? 50.0 : 34.4;

        $mapX = static fn (float $lx): float => 50.0 + ($lx - 50.0) * $pScale;
        $mapY = static fn (float $ly): float => 50.0 + ($ly - $pCenterY) * $pScale;

        $drawCapLine = function (
            float $x1,
            float $y1,
            float $x2,
            float $y2,
            float $lw,
            array $rgb
        ) use ($canvas, $ox, $oy, $scale, $pScale, $mapX, $mapY): void {
            $this->drawNormRoundCapLine(
                $canvas,
                $mapX($x1),
                $mapY($y1),
                $mapX($x2),
                $mapY($y2),
                $lw * $pScale,
                $ox,
                $oy,
                $scale,
                $rgb
            );
        };

        // 女性ピクトグラム（赤）
        $canvas->circle(
            $ox + $mapX(35.5) * $scale,
            $oy + $mapY(19.8) * $scale,
            3.5 * $pScale * $scale,
            $femaleRed,
            null,
            [],
            true
        );
        $drawCapLine(31.4, 26.2, 27.8, 36.8, 2.2, $femaleRed);
        $drawCapLine(39.6, 26.2, 43.2, 36.8, 2.2, $femaleRed);
        $this->drawNormPolygon($canvas, [
            [$mapX(32.0), $mapY(25.0)],
            [$mapX(39.0), $mapY(25.0)],
            [$mapX(42.5), $mapY(43.2)],
            [$mapX(28.5), $mapY(43.2)],
        ], $ox, $oy, $scale, $femaleRed);
        $drawCapLine(33.4, 43.2, 33.4, 51.6, 2.3, $femaleRed);
        $drawCapLine(37.6, 43.2, 37.6, 51.6, 2.3, $femaleRed);

        // 中央黒縦線
        $this->drawNormPolygon($canvas, [
            [$mapX(48.9), $mapY(16.0)],
            [$mapX(51.1), $mapY(16.0)],
            [$mapX(51.1), $mapY(52.8)],
            [$mapX(48.9), $mapY(52.8)],
        ], $ox, $oy, $scale, $black);

        // 男性ピクトグラム（濃紺）
        $canvas->circle(
            $ox + $mapX(64.5) * $scale,
            $oy + $mapY(19.8) * $scale,
            3.5 * $pScale * $scale,
            $maleNavy,
            null,
            [],
            true
        );
        $drawCapLine(59.4, 26.2, 69.6, 26.2, 2.2, $maleNavy);
        $drawCapLine(59.0, 26.4, 59.0, 38.2, 2.1, $maleNavy);
        $drawCapLine(70.0, 26.4, 70.0, 38.2, 2.1, $maleNavy);
        $this->drawNormPolygon($canvas, [
            [$mapX(60.8), $mapY(25.1)],
            [$mapX(68.2), $mapY(25.1)],
            [$mapX(68.2), $mapY(40.2)],
            [$mapX(60.8), $mapY(40.2)],
        ], $ox, $oy, $scale, $maleNavy);
        $drawCapLine(62.4, 40.0, 62.4, 51.6, 2.6, $maleNavy);
        $drawCapLine(66.6, 40.0, 66.6, 51.6, 2.6, $maleNavy);

        // 下段「100」ベクター描画（100円トイレのみ）
        if ($isPaid) {
            $this->drawNormRoundCapLine($canvas, 22.8, 60.8, 29.4, 60.8, 4.4, $ox, $oy, $scale, $slateBlue);
            $this->drawNormRoundCapLine($canvas, 29.4, 60.8, 29.4, 82.6, 4.4, $ox, $oy, $scale, $slateBlue);
            $canvas->circle($ox + 44.5 * $scale, $oy + 71.8 * $scale, 11.2 * $scale, $slateBlue, 4.4 * $scale, [], false);
            $canvas->circle($ox + 66.8 * $scale, $oy + 71.8 * $scale, 11.2 * $scale, $slateBlue, 4.4 * $scale, [], false);
        }
    }

    /**
     * 授乳室（ピンク円＋傾斜白哺乳瓶）ベクターシンボル描画
     */
    protected function drawNursingRoomSymbol(CPDF $canvas, float $x, float $y, float $w, float $h): void
    {
        $size = min($w, $h);
        $ox = $x + ($w - $size) / 2;
        $oy = $y + ($h - $size) / 2;
        $scale = $size / 100.0;

        $pink = [0.933, 0.435, 0.659]; // #ee6fa8
        $white = [1.0, 1.0, 1.0];

        $canvas->circle($ox + 50.0 * $scale, $oy + 50.0 * $scale, 47.0 * $scale, $pink, null, [], true);

        $rot = 33.0;

        // 乳首先端
        [$tx, $ty] = $this->rotateNormPoint(50.0, 17.6, 50.0, 50.0, $rot);
        $canvas->circle($ox + $tx * $scale, $oy + $ty * $scale, 3.8 * $scale, $white, null, [], true);

        // 乳首ネック〜ドーム部
        $domePts = [
            [46.3, 18.2],
            [53.7, 18.2],
            [53.4, 21.8],
            [54.2, 24.4],
            [57.2, 27.6],
            [59.8, 30.8],
            [40.2, 30.8],
            [42.8, 27.6],
            [45.8, 24.4],
            [46.6, 21.8],
        ];
        $this->drawNormPolygon($canvas, $domePts, $ox, $oy, $scale, $white, $rot);

        // キャップリング
        $this->drawNormRoundedRect($canvas, 37.0, 33.4, 26.0, 7.2, 3.6, 3.6, $ox, $oy, $scale, $white, $rot);

        // ボトル本体
        $this->drawNormRoundedRect($canvas, 35.0, 43.2, 30.0, 39.4, 5.4, 8.4, $ox, $oy, $scale, $white, $rot);

        // ボトル左側 5本目盛り切り欠き
        foreach ([49.6, 55.3, 61.0, 66.7, 72.4] as $ny) {
            $this->drawNormRoundedRect($canvas, 33.8, $ny, 10.8, 2.5, 1.25, 1.25, $ox, $oy, $scale, $pink, $rot);
        }
    }

    /**
     * 2D座標を基準点 (cx, cy) 周りに時計回り deg 度回転する
     *
     * @return array{0: float, 1: float}
     */
    protected function rotateNormPoint(float $px, float $py, float $cx, float $cy, float $deg): array
    {
        $rad = deg2rad($deg);
        $cos = cos($rad);
        $sin = sin($rad);
        $dx = $px - $cx;
        $dy = $py - $cy;

        return [
            $cx + $dx * $cos - $dy * $sin,
            $cy + $dx * $sin + $dy * $cos,
        ];
    }

    /**
     * 0..100 正規化座標のポリゴンを回転・スケーリングして CPDF へ塗りつぶし描画する
     *
     * @param  array<int, array{0: float, 1: float}>  $pts
     * @param  array{float, float, float}  $rgb
     */
    protected function drawNormPolygon(
        CPDF $canvas,
        array $pts,
        float $ox,
        float $oy,
        float $scale,
        array $rgb,
        float $rotDeg = 0.0,
        float $rotCx = 50.0,
        float $rotCy = 50.0
    ): void {
        $flat = [];
        foreach ($pts as [$lx, $ly]) {
            if ($rotDeg !== 0.0) {
                [$lx, $ly] = $this->rotateNormPoint($lx, $ly, $rotCx, $rotCy, $rotDeg);
            }
            $flat[] = $ox + $lx * $scale;
            $flat[] = $oy + $ly * $scale;
        }
        $canvas->polygon($flat, $rgb, null, [], true);
    }

    /**
     * 0..100 正規化座標の角丸矩形を回転対応ポリゴンとして描画する
     *
     * @param  array{float, float, float}  $rgb
     */
    protected function drawNormRoundedRect(
        CPDF $canvas,
        float $x,
        float $y,
        float $w,
        float $h,
        float $rTop,
        float $rBottom,
        float $ox,
        float $oy,
        float $scale,
        array $rgb,
        float $rotDeg = 0.0,
        float $rotCx = 50.0,
        float $rotCy = 50.0
    ): void {
        $rt = min($rTop, $w / 2, $h / 2);
        $rb = min($rBottom, $w / 2, $h / 2);
        $steps = 8;
        $pts = [];

        for ($i = 0; $i <= $steps; $i++) {
            $a = deg2rad(-90 + 90 * ($i / $steps));
            $pts[] = [$x + $w - $rt + $rt * cos($a), $y + $rt + $rt * sin($a)];
        }
        for ($i = 0; $i <= $steps; $i++) {
            $a = deg2rad(90 * ($i / $steps));
            $pts[] = [$x + $w - $rb + $rb * cos($a), $y + $h - $rb + $rb * sin($a)];
        }
        for ($i = 0; $i <= $steps; $i++) {
            $a = deg2rad(90 + 90 * ($i / $steps));
            $pts[] = [$x + $rb + $rb * cos($a), $y + $h - $rb + $rb * sin($a)];
        }
        for ($i = 0; $i <= $steps; $i++) {
            $a = deg2rad(180 + 90 * ($i / $steps));
            $pts[] = [$x + $rt + $rt * cos($a), $y + $rt + $rt * sin($a)];
        }

        $this->drawNormPolygon($canvas, $pts, $ox, $oy, $scale, $rgb, $rotDeg, $rotCx, $rotCy);
    }

    /**
     * 0..100 正規化座標の太線（両端丸キャップ）を描画する
     *
     * @param  array{float, float, float}  $rgb
     */
    protected function drawNormRoundCapLine(
        CPDF $canvas,
        float $x1,
        float $y1,
        float $x2,
        float $y2,
        float $width,
        float $ox,
        float $oy,
        float $scale,
        array $rgb
    ): void {
        $sx1 = $ox + $x1 * $scale;
        $sy1 = $oy + $y1 * $scale;
        $sx2 = $ox + $x2 * $scale;
        $sy2 = $oy + $y2 * $scale;
        $sw = $width * $scale;

        $canvas->line($sx1, $sy1, $sx2, $sy2, $rgb, $sw, [], 'round');
        $canvas->circle($sx1, $sy1, $sw / 2, $rgb, null, [], true);
        $canvas->circle($sx2, $sy2, $sw / 2, $rgb, null, [], true);
    }

    /**
     * エリア注記テキスト記号
     *
     * @param  array{float, float, float}  $rgb
     */
    protected function drawAreaNoteSymbol(
        CPDF $canvas,
        string $font,
        SiteMapPlacement $placement,
        float $x,
        float $y,
        float $w,
        float $h,
        array $rgb
    ): void {
        $lines = explode("\n", (string) $placement->display_text);
        $fontSize = $placement->font_size ? (float) $placement->font_size : 6.2;
        $lineH = $fontSize * 1.25;
        $canvas->filled_rectangle($x, $y, $w, max($h, count($lines) * $lineH), [1.0, 1.0, 1.0]);
        foreach ($lines as $idx => $line) {
            $this->textRenderer->drawMixedText($canvas, $x + 1.0, $y + $idx * $lineH, $line, $font, $fontSize, $rgb);
        }
    }

    /**
     * 45°斜めハッチング描画
     *
     * @param  array{float, float, float}  $rgb
     */
    protected function drawDiagonalHatching(CPDF $canvas, float $x, float $y, float $w, float $h, array $rgb, float $step, float $lineW): void
    {
        for ($d = -$h; $d <= $w; $d += $step) {
            $x1 = $x + $d;
            $y1 = $y + $h;
            $x2 = $x + $d + $h;
            $y2 = $y;

            // クリッピング: [x, x+w] x [y, y+h]
            if ($x1 < $x) {
                $y1 -= ($x - $x1);
                $x1 = $x;
            }
            if ($x2 > $x + $w) {
                $y2 += ($x2 - ($x + $w));
                $x2 = $x + $w;
            }
            if ($x1 <= $x + $w && $x2 >= $x && $y1 >= $y && $y2 <= $y + $h) {
                $canvas->line($x1, $y1, $x2, $y2, $rgb, $lineW);
            }
        }
    }
}
