<?php

namespace Tests\Unit\Services\SiteMapPdf;

use App\Enums\BoothFacilityCategory;
use App\Models\BoothFacilityMaster;
use App\Models\SiteMapPlacement;
use App\Services\SiteMapPdf\PdfMixedTextRenderer;
use Dompdf\Adapter\CPDF;
use Dompdf\Dompdf;
use PHPUnit\Framework\TestCase;

class PdfMixedTextRendererTest extends TestCase
{
    private PdfMixedTextRenderer $renderer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->renderer = new PdfMixedTextRenderer;
    }

    public function test_split_mixed_text_handles_empty_japanese_ascii_and_mixed_strings(): void
    {
        $this->assertSame([], $this->renderer->splitMixedText(''));

        $this->assertSame([
            ['text' => 'WANDA', 'is_ascii' => true],
        ], $this->renderer->splitMixedText('WANDA'));

        $this->assertSame([
            ['text' => 'まるお酒場', 'is_ascii' => false],
        ], $this->renderer->splitMixedText('まるお酒場'));

        $this->assertSame([
            ['text' => '保土ヶ谷宿場まつり', 'is_ascii' => false],
            ['text' => ' 1/400 A3 ', 'is_ascii' => true],
            ['text' => '配置図', 'is_ascii' => false],
        ], $this->renderer->splitMixedText('保土ヶ谷宿場まつり 1/400 A3 配置図'));
    }

    public function test_resolve_font_chunks_falls_back_to_dejavu_for_missing_japanese_glyphs(): void
    {
        $rootDir = dirname(__DIR__, 4);
        $fontDir = $rootDir.'/storage/fonts';
        if (! is_dir($fontDir)) {
            $this->markTestSkipped('storage/fonts directory does not exist.');
        }

        $dompdf = new Dompdf;
        $options = $dompdf->getOptions();
        $options->setFontDir($fontDir);
        $options->setFontCache($fontDir);
        $dompdf->loadHtml('<!DOCTYPE html><html><body>&nbsp;</body></html>');
        $dompdf->render();

        /** @var CPDF $canvas */
        $canvas = $dompdf->getCanvas();
        $jpFont = $dompdf->getFontMetrics()->getFont('japanesefont', 'normal');
        $djFont = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $djBold = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'bold');
        if (! $jpFont || ! $djFont) {
            $this->markTestSkipped('japanesefont or DejaVu Sans not installed in font cache.');
        }

        $chunks = $this->renderer->resolveFontChunks(
            $canvas,
            '← WC¥ Café Oky’s ※■♪…',
            $jpFont,
            $djFont,
            true,
            $djBold ?: $djFont,
        );

        $joined = implode('', array_column($chunks, 'text'));
        $this->assertSame('← WC¥ Café Oky’s ※■♪…', $joined);

        $fontsUsed = array_unique(array_column($chunks, 'font'));
        $this->assertContains('Helvetica-Bold', $fontsUsed);
        $this->assertContains($djBold ?: $djFont, $fontsUsed);
        $this->assertNotEmpty($chunks);
    }

    public function test_measure_truncate_and_wrap_mixed_text_stay_within_bounds(): void
    {
        $rootDir = dirname(__DIR__, 4);
        $fontDir = $rootDir.'/storage/fonts';
        if (! is_dir($fontDir)) {
            $this->markTestSkipped('storage/fonts directory does not exist.');
        }

        $dompdf = new Dompdf;
        $options = $dompdf->getOptions();
        $options->setFontDir($fontDir);
        $options->setFontCache($fontDir);
        $dompdf->loadHtml('<!DOCTYPE html><html><body>&nbsp;</body></html>');
        $dompdf->render();

        /** @var CPDF $canvas */
        $canvas = $dompdf->getCanvas();
        $jpFont = $dompdf->getFontMetrics()->getFont('japanesefont', 'normal');
        $djFont = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        if (! $jpFont || ! $djFont) {
            $this->markTestSkipped('japanesefont or DejaVu Sans not installed in font cache.');
        }

        $longText = '第34回 保土ケ谷宿場まつり 来場者ガイドマップ（北側・旧東海道沿い出店案内）';
        $maxW = 95.0;

        $truncated = $this->renderer->truncateMixedText($canvas, $longText, $jpFont, 8.0, $maxW, $djFont, '…', true);
        $this->assertStringEndsWith('…', $truncated);
        $this->assertLessThanOrEqual($maxW + 0.5, $this->renderer->measureMixedTextWidth($canvas, $truncated, $jpFont, 8.0, $djFont, true));

        $wrapped = $this->renderer->wrapMixedText($canvas, $longText, $jpFont, 8.0, $maxW, 3, $djFont, true);
        $this->assertLessThanOrEqual(3, count($wrapped));
        $this->assertNotEmpty($wrapped);
        foreach ($wrapped as $line) {
            $this->assertLessThanOrEqual($maxW + 0.5, $this->renderer->measureMixedTextWidth($canvas, $line, $jpFont, 8.0, $djFont, true));
        }
    }

    public function test_draw_centered_text_with_mask_aligns_baselines_to_object_vertical_center(): void
    {
        $jpFont = 'japanesefont';
        $baselineFor = static function (string $font, float $size) use ($jpFont): float {
            return $font === $jpFont ? 1.309 * $size : 0.925 * $size;
        };

        $recordedTexts = [];
        $canvas = $this->createMock(CPDF::class);
        $canvas->method('get_text_width')->willReturnCallback(
            static function (string $text, string $font, float $size): float {
                return mb_strlen($text, 'UTF-8') * $size * ($font === 'Helvetica' ? 0.55 : 1.0);
            }
        );
        $canvas->method('get_font_baseline')->willReturnCallback($baselineFor);
        $canvas->expects($this->exactly(3))->method('filled_rectangle');
        $canvas->method('text')->willReturnCallback(
            static function (float $x, float $y, string $text, string $font, float $size) use (&$recordedTexts): void {
                $recordedTexts[] = compact('x', 'y', 'text', 'font', 'size');
            }
        );

        // 1. 単一行ブース番号（A49, 自動フォントサイズ 6.2）
        $boothMaster = new BoothFacilityMaster;
        $boothMaster->category = BoothFacilityCategory::GozaOutdoorCooking;
        $boothMaster->name = 'テスト出店';

        $boothPlacement = new SiteMapPlacement;
        $boothPlacement->code = 'A49';
        $boothPlacement->font_size = null;
        $boothPlacement->setRelation('boothFacilityMaster', $boothMaster);

        $recordedTexts = [];
        $this->renderer->drawCenteredTextWithMask($canvas, $jpFont, $boothPlacement, 100.0, 200.0, 13.86, 13.86, [0.8, 0.0, 0.0]);
        $this->assertCount(1, $recordedTexts);
        $call = $recordedTexts[0];
        $this->assertSame('A49', $call['text']);
        $this->assertSame('Helvetica', $call['font']);
        $this->assertEqualsWithDelta(
            200.0 + 13.86 / 2.0 + 6.2 * 0.36,
            $call['y'] + $baselineFor($call['font'], $call['size']),
            0.001
        );

        // 2. 単一行の英数字・日本語混在（A1 本部, font_size=6.0）
        $hqMaster = new BoothFacilityMaster;
        $hqMaster->category = BoothFacilityCategory::Headquarters;
        $hqMaster->name = '本部';

        $mixedPlacement = new SiteMapPlacement;
        $mixedPlacement->label_override = 'A1 本部';
        $mixedPlacement->font_size = 6.0;
        $mixedPlacement->setRelation('boothFacilityMaster', $hqMaster);

        $recordedTexts = [];
        $this->renderer->drawCenteredTextWithMask($canvas, $jpFont, $mixedPlacement, 10.0, 50.0, 40.0, 20.0, [0.0, 0.0, 0.0]);
        $this->assertCount(2, $recordedTexts);
        $expectedMixedBaseline = 50.0 + 20.0 / 2.0 + 6.0 * 0.36;
        $actualMixedBaselines = array_map(
            static fn (array $item): float => $item['y'] + $baselineFor($item['font'], $item['size']),
            $recordedTexts
        );
        $this->assertSame('Helvetica', $recordedTexts[0]['font']);
        $this->assertSame($jpFont, $recordedTexts[1]['font']);
        $this->assertEqualsWithDelta($expectedMixedBaseline, $actualMixedBaselines[0], 0.001);
        $this->assertEqualsWithDelta($expectedMixedBaseline, $actualMixedBaselines[1], 0.001);
        $this->assertEqualsWithDelta($actualMixedBaselines[0], $actualMixedBaselines[1], 0.001);

        // 3. 複数行（本部\n受付, font_size=5.0）
        $multiLinePlacement = new SiteMapPlacement;
        $multiLinePlacement->label_override = "本部\n受付";
        $multiLinePlacement->font_size = 5.0;
        $multiLinePlacement->setRelation('boothFacilityMaster', $hqMaster);

        $recordedTexts = [];
        $this->renderer->drawCenteredTextWithMask($canvas, $jpFont, $multiLinePlacement, 20.0, 80.0, 30.0, 24.0, [0.0, 0.0, 0.0]);
        $this->assertCount(2, $recordedTexts);
        $lineHeight = 5.0 * 1.18;
        $this->assertEqualsWithDelta(
            92.0 - 0.5 * $lineHeight + 5.0 * 0.36,
            $recordedTexts[0]['y'] + $baselineFor($recordedTexts[0]['font'], $recordedTexts[0]['size']),
            0.001
        );
        $this->assertEqualsWithDelta(
            92.0 + 0.5 * $lineHeight + 5.0 * 0.36,
            $recordedTexts[1]['y'] + $baselineFor($recordedTexts[1]['font'], $recordedTexts[1]['size']),
            0.001
        );
    }
}
