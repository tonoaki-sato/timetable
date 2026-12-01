<?php

namespace Tests\Unit\Services\VisitorMapPdf;

use App\Services\VisitorMapPdf\VisitorMapPdfShapeHelper;
use Dompdf\Adapter\CPDF;
use Dompdf\Dompdf;
use PHPUnit\Framework\TestCase;

class VisitorMapPdfShapeHelperTest extends TestCase
{
    private VisitorMapPdfShapeHelper $helper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->helper = new VisitorMapPdfShapeHelper;
    }

    public function test_rounded_rect_points_starts_and_closes_at_top_edge_midpoint(): void
    {
        // 角丸あり
        $pts = $this->helper->roundedRectPoints(10.0, 20.0, 100.0, 40.0, 6.0, 6.0);
        $count = count($pts);
        $this->assertGreaterThanOrEqual(8, $count);
        $this->assertSame(0, $count % 2);
        $this->assertEqualsWithDelta(60.0, $pts[0], 0.001);
        $this->assertEqualsWithDelta(20.0, $pts[1], 0.001);
        $this->assertEqualsWithDelta($pts[0], $pts[$count - 2], 0.001);
        $this->assertEqualsWithDelta($pts[1], $pts[$count - 1], 0.001);

        // 角丸なし（シャープ矩形）
        $sharpPts = $this->helper->roundedRectPoints(10.0, 20.0, 100.0, 40.0, 0.0, 0.0);
        $sharpCount = count($sharpPts);
        $this->assertSame(12, $sharpCount);
        $this->assertEqualsWithDelta(60.0, $sharpPts[0], 0.001);
        $this->assertEqualsWithDelta(20.0, $sharpPts[1], 0.001);
        $this->assertEqualsWithDelta($sharpPts[0], $sharpPts[$sharpCount - 2], 0.001);
        $this->assertEqualsWithDelta($sharpPts[1], $sharpPts[$sharpCount - 1], 0.001);

        // アフィン変換適用時
        $matrix = [2.0, 0.0, 0.0, 2.0, 5.0, 15.0];
        $txPts = $this->helper->roundedRectPoints(10.0, 20.0, 100.0, 40.0, 6.0, 6.0, $matrix);
        $txCount = count($txPts);
        $this->assertEqualsWithDelta(125.0, $txPts[0], 0.001);
        $this->assertEqualsWithDelta(55.0, $txPts[1], 0.001);
        $this->assertEqualsWithDelta($txPts[0], $txPts[$txCount - 2], 0.001);
        $this->assertEqualsWithDelta($txPts[1], $txPts[$txCount - 1], 0.001);
    }

    public function test_close_polygon_points_closes_open_polygons_and_preserves_closed_or_short_lists(): void
    {
        // 未閉鎖の三角形は始点が末尾へ補完される
        $closed = $this->helper->closePolygonPoints([0.0, 0.0, 10.0, 0.0, 5.0, 8.0]);
        $this->assertSame([0.0, 0.0, 10.0, 0.0, 5.0, 8.0, 0.0, 0.0], $closed);

        // 既閉鎖ポリゴンは重複頂点を追加しない
        $alreadyClosed = [1.0, 2.0, 11.0, 2.0, 11.0, 12.0, 1.0, 2.0];
        $this->assertSame($alreadyClosed, $this->helper->closePolygonPoints($alreadyClosed));

        // 3頂点未満は変更しない
        $tooShort = [1.0, 2.0, 3.0, 4.0];
        $this->assertSame($tooShort, $this->helper->closePolygonPoints($tooShort));
    }

    public function test_draw_rounded_rect_emits_closed_stroke_path_in_cpdf_stream(): void
    {
        $dompdf = new Dompdf;
        $dompdf->loadHtml('<html><body>&nbsp;</body></html>');
        $dompdf->setPaper([0, 0, 300.0, 200.0], 'portrait');
        $dompdf->render();

        /** @var CPDF $canvas */
        $canvas = $dompdf->getCanvas();
        $this->helper->drawRoundedRect(
            $canvas,
            20.0,
            30.0,
            160.0,
            80.0,
            6.0,
            [1.0, 0.98, 0.95],
            [0.54, 0.15, 0.12],
            1.2,
        );

        $pdf = (string) $dompdf->output();
        $this->assertMatchesRegularExpression('/stream\r?\n(.*?)\r?\nendstream/s', $pdf);

        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streamMatches);
        $decodedStreams = '';
        foreach ($streamMatches[1] as $rawStream) {
            $uncompressed = @gzuncompress($rawStream);
            $decodedStreams .= ($uncompressed !== false ? $uncompressed : $rawStream)."\n";
        }

        $matchedPaths = [];
        preg_match_all(
            '/(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+m\s+((?:-?\d+(?:\.\d+)?\s+-?\d+(?:\.\d+)?\s+l\s+){2,})S/',
            $decodedStreams,
            $matchedPaths,
            PREG_SET_ORDER,
        );

        $this->assertNotEmpty($matchedPaths);

        foreach ($matchedPaths as $pathMatch) {
            $startX = (float) $pathMatch[1];
            $startY = (float) $pathMatch[2];
            preg_match_all('/(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+l/', $pathMatch[3], $linePts, PREG_SET_ORDER);
            $last = end($linePts);
            $this->assertIsArray($last);
            $endX = (float) $last[1];
            $endY = (float) $last[2];

            $this->assertEqualsWithDelta($startX, $endX, 0.02);
            $this->assertEqualsWithDelta($startY, $endY, 0.02);
        }
    }
}
