<?php

namespace Tests\Unit\Services\SiteMapPdf;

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
}
