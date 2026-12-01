<?php

namespace App\Services\VisitorMapPdf;

use Dompdf\Adapter\CPDF;

class VisitorMapPdfShapeHelper
{
    /**
     * アフィン変換行列（任意）を適用した角丸矩形ポリゴン頂点列を生成
     *
     * @param  array{float, float, float, float, float, float}|null  $matrix
     * @return list<float>
     */
    public function roundedRectPoints(
        float $x,
        float $y,
        float $w,
        float $h,
        float $rx,
        float $ry,
        ?array $matrix = null,
        int $arcSteps = 5,
    ): array {
        $rx = max(0.0, min($rx, $w / 2.0));
        $ry = max(0.0, min($ry, $h / 2.0));
        $midX = $x + $w / 2.0;

        if ($rx <= 0.01 || $ry <= 0.01) {
            return $this->transformPointList([
                $midX, $y,
                $x + $w, $y,
                $x + $w, $y + $h,
                $x, $y + $h,
                $x, $y,
                $midX, $y,
            ], $matrix);
        }

        $arcSteps = max(2, $arcSteps);
        $rawPts = [$midX, $y];

        // Top-right corner (-PI/2 .. 0)
        $trCx = $x + $w - $rx;
        $trCy = $y + $ry;
        for ($i = 0; $i <= $arcSteps; $i++) {
            $ang = -M_PI_2 + (M_PI_2 * ($i / $arcSteps));
            $rawPts[] = $trCx + $rx * cos($ang);
            $rawPts[] = $trCy + $ry * sin($ang);
        }

        // Bottom-right corner (0 .. PI/2)
        $brCx = $x + $w - $rx;
        $brCy = $y + $h - $ry;
        for ($i = 0; $i <= $arcSteps; $i++) {
            $ang = M_PI_2 * ($i / $arcSteps);
            $rawPts[] = $brCx + $rx * cos($ang);
            $rawPts[] = $brCy + $ry * sin($ang);
        }

        // Bottom-left corner (PI/2 .. PI)
        $blCx = $x + $rx;
        $blCy = $y + $h - $ry;
        for ($i = 0; $i <= $arcSteps; $i++) {
            $ang = M_PI_2 + (M_PI_2 * ($i / $arcSteps));
            $rawPts[] = $blCx + $rx * cos($ang);
            $rawPts[] = $blCy + $ry * sin($ang);
        }

        // Top-left corner (PI .. 3*PI/2)
        $tlCx = $x + $rx;
        $tlCy = $y + $ry;
        for ($i = 0; $i <= $arcSteps; $i++) {
            $ang = M_PI + (M_PI_2 * ($i / $arcSteps));
            $rawPts[] = $tlCx + $rx * cos($ang);
            $rawPts[] = $tlCy + $ry * sin($ang);
        }

        $rawPts[] = $midX;
        $rawPts[] = $y;

        return $this->transformPointList($rawPts, $matrix);
    }

    /**
     * Cpdf::polygon($pts, false) が開パス 'S' で描画するため、3頂点以上のポリゴン末尾に始点を補完して閉じる
     *
     * @param  list<float>  $pts
     * @return list<float>
     */
    public function closePolygonPoints(array $pts): array
    {
        $count = count($pts);
        if ($count < 6) {
            return $pts;
        }

        $firstX = $pts[0];
        $firstY = $pts[1];
        $lastX = $pts[$count - 2];
        $lastY = $pts[$count - 1];

        if (abs($firstX - $lastX) > 0.001 || abs($firstY - $lastY) > 0.001) {
            $pts[] = $firstX;
            $pts[] = $firstY;
        }

        return $pts;
    }

    /**
     * 角丸矩形の塗り・枠線を描画
     *
     * @param  array{float, float, float}|null  $fillRgb
     * @param  array{float, float, float}|null  $strokeRgb
     * @param  list<float>  $dashStyle
     */
    public function drawRoundedRect(
        CPDF $canvas,
        float $x,
        float $y,
        float $w,
        float $h,
        float $radius,
        ?array $fillRgb = null,
        ?array $strokeRgb = null,
        float $strokeWidth = 0.8,
        array $dashStyle = [],
    ): void {
        $pts = $this->roundedRectPoints($x, $y, $w, $h, $radius, $radius);

        if ($fillRgb !== null) {
            $canvas->polygon($pts, $fillRgb, null, [], true);
        }

        if ($strokeRgb !== null) {
            $canvas->polygon($pts, $strokeRgb, $strokeWidth, $dashStyle, false);
        }
    }

    /**
     * 左アクセント帯付きの角丸カードを描画（クリップで角丸内側へ綺麗に収める）
     *
     * @param  array{float, float, float}  $bgRgb
     * @param  array{float, float, float}  $borderRgb
     */
    public function drawRoundedCardWithLeftAccent(
        CPDF $canvas,
        float $x,
        float $y,
        float $w,
        float $h,
        float $radius,
        float $accentW,
        array $bgRgb,
        array $borderRgb,
        float $borderWidth = 0.85,
    ): void {
        $radius = max(0.0, min($radius, $w / 2.0, $h / 2.0));
        $pts = $this->roundedRectPoints($x, $y, $w, $h, $radius, $radius);

        $canvas->polygon($pts, $bgRgb, null, [], true);

        $canvas->save();
        $canvas->clipping_roundrectangle($x, $y, $w, $h, $radius, $radius, $radius, $radius);
        $canvas->filled_rectangle($x, $y, $accentW, $h, $borderRgb);
        $canvas->clipping_end();
        $canvas->restore();

        $canvas->polygon($pts, $borderRgb, $borderWidth, [], false);
    }

    /**
     * @param  list<float>  $pts
     * @param  array{float, float, float, float, float, float}|null  $matrix
     * @return list<float>
     */
    protected function transformPointList(array $pts, ?array $matrix): array
    {
        if ($matrix === null) {
            return $pts;
        }

        $transformed = [];
        for ($i = 0; $i + 1 < count($pts); $i += 2) {
            $px = $pts[$i];
            $py = $pts[$i + 1];
            $transformed[] = $matrix[0] * $px + $matrix[2] * $py + $matrix[4];
            $transformed[] = $matrix[1] * $px + $matrix[3] * $py + $matrix[5];
        }

        return $transformed;
    }
}
