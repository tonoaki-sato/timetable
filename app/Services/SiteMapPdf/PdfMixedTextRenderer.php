<?php

namespace App\Services\SiteMapPdf;

use App\Models\SiteMapPlacement;
use Dompdf\Adapter\CPDF;

class PdfMixedTextRenderer
{
    /**
     * 視覚的垂直中心からベースラインまでのオフセット比率（フォントサイズ比）
     */
    protected const float VISUAL_CENTER_BASELINE_RATIO = 0.36;

    /** @var array<string, bool> */
    protected array $glyphSupportCache = [];

    /**
     * フォントが指定文字のグリフをサポートするかキャッシュ付きで判定
     */
    public function fontSupportsChar(CPDF $canvas, string $font, string $char): bool
    {
        $key = $font."\0".$char;
        if (array_key_exists($key, $this->glyphSupportCache)) {
            return $this->glyphSupportCache[$key];
        }

        $supported = $canvas->font_supports_char($font, $char);
        $this->glyphSupportCache[$key] = $supported;

        return $supported;
    }

    /**
     * ASCII・日本語・未収録記号（DejaVuSans 等へフォールバック）をフォント別にチャンク分割
     *
     * @return list<array{text: string, font: string, is_jp: bool}>
     */
    public function resolveFontChunks(
        CPDF $canvas,
        string $text,
        string $japaneseFont,
        ?string $fallbackFont = null,
        bool $bold = false,
        ?string $fallbackBoldFont = null,
    ): array {
        if ($text === '') {
            return [];
        }

        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if (! is_array($chars)) {
            return [];
        }

        $asciiFont = $bold ? 'Helvetica-Bold' : 'Helvetica';
        $preferredFallback = ($bold && $fallbackBoldFont !== null) ? $fallbackBoldFont : $fallbackFont;
        $chunks = [];

        foreach ($chars as $ch) {
            if (preg_match('/^[\x20-\x7E]$/', $ch) === 1) {
                $font = $asciiFont;
                $isJp = false;
            } elseif ($this->fontSupportsChar($canvas, $japaneseFont, $ch)) {
                $font = $japaneseFont;
                $isJp = true;
            } elseif ($preferredFallback !== null && $this->fontSupportsChar($canvas, $preferredFallback, $ch)) {
                $font = $preferredFallback;
                $isJp = false;
            } elseif ($fallbackFont !== null && $fallbackFont !== $preferredFallback && $this->fontSupportsChar($canvas, $fallbackFont, $ch)) {
                $font = $fallbackFont;
                $isJp = false;
            } else {
                $font = $japaneseFont;
                $isJp = true;
            }

            $lastIdx = count($chunks) - 1;
            if ($lastIdx >= 0 && $chunks[$lastIdx]['font'] === $font && $chunks[$lastIdx]['is_jp'] === $isJp) {
                $chunks[$lastIdx]['text'] .= $ch;
            } else {
                $chunks[] = [
                    'text' => $ch,
                    'font' => $font,
                    'is_jp' => $isJp,
                ];
            }
        }

        return $chunks;
    }

    /**
     * フォールバック含め実描画時と同一フォント分割で文字列幅（pt）を計測
     */
    public function measureMixedTextWidth(
        CPDF $canvas,
        string $text,
        string $japaneseFont,
        float $size,
        ?string $fallbackFont = null,
        bool $bold = false,
        ?string $fallbackBoldFont = null,
    ): float {
        $chunks = $this->resolveFontChunks($canvas, $text, $japaneseFont, $fallbackFont, $bold, $fallbackBoldFont);
        $width = 0.0;
        foreach ($chunks as $chunk) {
            $width += (float) $canvas->get_text_width($chunk['text'], $chunk['font'], $size);
        }

        return $width;
    }

    /**
     * 指定幅（pt）に収まるよう二分探索で切り詰め、超過時は省略記号を付与
     */
    public function truncateMixedText(
        CPDF $canvas,
        string $text,
        string $japaneseFont,
        float $size,
        float $maxWidth,
        ?string $fallbackFont = null,
        string $ellipsis = '…',
        bool $bold = false,
        ?string $fallbackBoldFont = null,
    ): string {
        if ($text === '' || $maxWidth <= 0.0) {
            return '';
        }

        if ($this->measureMixedTextWidth($canvas, $text, $japaneseFont, $size, $fallbackFont, $bold, $fallbackBoldFont) <= $maxWidth) {
            return $text;
        }

        $len = mb_strlen($text, 'UTF-8');
        $low = 0;
        $high = $len;
        $best = 0;

        while ($low <= $high) {
            $mid = intdiv($low + $high, 2);
            $candidate = mb_substr($text, 0, $mid, 'UTF-8').$ellipsis;
            $w = $this->measureMixedTextWidth($canvas, $candidate, $japaneseFont, $size, $fallbackFont, $bold, $fallbackBoldFont);
            if ($w <= $maxWidth) {
                $best = $mid;
                $low = $mid + 1;
            } else {
                $high = $mid - 1;
            }
        }

        if ($best <= 0) {
            $ellipsisW = $this->measureMixedTextWidth($canvas, $ellipsis, $japaneseFont, $size, $fallbackFont, $bold, $fallbackBoldFont);

            return $ellipsisW <= $maxWidth ? $ellipsis : mb_substr($text, 0, 1, 'UTF-8');
        }

        return rtrim(mb_substr($text, 0, $best, 'UTF-8')).$ellipsis;
    }

    /**
     * 指定幅（pt）で最大行数まで自動折り返し（最終行超過時は省略記号を付与）
     *
     * @return list<string>
     */
    public function wrapMixedText(
        CPDF $canvas,
        string $text,
        string $japaneseFont,
        float $size,
        float $maxWidth,
        int $maxLines = 3,
        ?string $fallbackFont = null,
        bool $bold = false,
        ?string $fallbackBoldFont = null,
    ): array {
        $text = trim($text);
        if ($text === '' || $maxLines <= 0 || $maxWidth <= 0.0) {
            return [];
        }

        $paragraphs = preg_split('/\R/u', $text) ?: [$text];
        $lines = [];
        $totalParagraphs = count($paragraphs);

        foreach ($paragraphs as $pIdx => $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }

            $chars = preg_split('//u', $paragraph, -1, PREG_SPLIT_NO_EMPTY);
            if (! is_array($chars)) {
                continue;
            }

            $idx = 0;
            $charCount = count($chars);
            while ($idx < $charCount) {
                $isLastAllowedLine = count($lines) === $maxLines - 1;
                if ($isLastAllowedLine) {
                    $restParagraph = implode('', array_slice($chars, $idx));
                    $restParagraphs = array_slice($paragraphs, $pIdx + 1);
                    $restOther = trim(implode(' ', array_filter($restParagraphs, fn (string $p): bool => trim($p) !== '')));
                    $combinedRest = $restOther !== '' ? $restParagraph.' '.$restOther : $restParagraph;
                    $lines[] = $this->truncateMixedText($canvas, $combinedRest, $japaneseFont, $size, $maxWidth, $fallbackFont, '…', $bold, $fallbackBoldFont);

                    return $lines;
                }

                $current = '';
                while ($idx < $charCount) {
                    $next = $current.$chars[$idx];
                    $w = $this->measureMixedTextWidth($canvas, $next, $japaneseFont, $size, $fallbackFont, $bold, $fallbackBoldFont);
                    if ($w > $maxWidth && $current !== '') {
                        break;
                    }
                    $current = $next;
                    $idx++;
                    if ($w > $maxWidth) {
                        break;
                    }
                }

                $trimmed = trim($current);
                if ($trimmed !== '') {
                    $lines[] = $trimmed;
                }
            }

            if (count($lines) >= $maxLines && $pIdx < $totalParagraphs - 1) {
                break;
            }
        }

        return array_slice($lines, 0, $maxLines);
    }

    /**
     * 厳密なベースラインY座標に合わせてフォールバック付き混在テキストを描画
     *
     * @param  array{float, float, float}  $color
     */
    public function drawMixedTextAtBaseline(
        CPDF $canvas,
        float $x,
        float $baselineY,
        string $text,
        string $japaneseFont,
        float $size,
        array $color,
        ?string $fallbackFont = null,
        bool $bold = false,
        ?string $fallbackBoldFont = null,
    ): float {
        $chunks = $this->resolveFontChunks($canvas, $text, $japaneseFont, $fallbackFont, $bold, $fallbackBoldFont);
        $currentX = $x;

        foreach ($chunks as $chunk) {
            $chunkBaseline = (float) $canvas->get_font_baseline($chunk['font'], $size);
            $drawY = $baselineY - $chunkBaseline;
            $canvas->text($currentX, $drawY, $chunk['text'], $chunk['font'], $size, $color);

            if ($bold && $chunk['is_jp']) {
                $canvas->text($currentX + max(0.14, $size * 0.022), $drawY, $chunk['text'], $chunk['font'], $size, $color);
            }

            $currentX += (float) $canvas->get_text_width($chunk['text'], $chunk['font'], $size);
        }

        return $currentX - $x;
    }

    /**
     * 視覚上端（キャップハイト基準）を揃えて描画
     *
     * @param  array{float, float, float}  $color
     */
    public function drawMixedTextTopAligned(
        CPDF $canvas,
        float $x,
        float $topY,
        string $text,
        string $japaneseFont,
        float $size,
        array $color,
        ?string $fallbackFont = null,
        bool $bold = false,
        ?string $fallbackBoldFont = null,
    ): float {
        return $this->drawMixedTextAtBaseline($canvas, $x, $topY + $size * 0.82, $text, $japaneseFont, $size, $color, $fallbackFont, $bold, $fallbackBoldFont);
    }

    /**
     * 指定中心座標 (cx, cy) に上下左右中央揃えで描画
     *
     * @param  array{float, float, float}  $color
     */
    public function drawMixedTextCentered(
        CPDF $canvas,
        float $cx,
        float $cy,
        string $text,
        string $japaneseFont,
        float $size,
        array $color,
        ?string $fallbackFont = null,
        bool $bold = false,
        ?string $fallbackBoldFont = null,
    ): float {
        $w = $this->measureMixedTextWidth($canvas, $text, $japaneseFont, $size, $fallbackFont, $bold, $fallbackBoldFont);

        return $this->drawMixedTextAtBaseline($canvas, $cx - $w / 2.0, $cy + $size * self::VISUAL_CENTER_BASELINE_RATIO, $text, $japaneseFont, $size, $color, $fallbackFont, $bold, $fallbackBoldFont);
    }

    /**
     * 文字列を ASCII印刷可能文字（半角英数字・記号）と非ASCII（日本語等）のチャンク配列に分割
     *
     * @return array<int, array{text: string, is_ascii: bool}>
     */
    public function splitMixedText(string $text): array
    {
        if ($text === '') {
            return [];
        }

        preg_match_all('/([\x20-\x7E]+|[^\x20-\x7E]+)/u', $text, $matches);
        $chunks = [];
        foreach ($matches[1] as $chunk) {
            $chunks[] = [
                'text' => $chunk,
                'is_ascii' => preg_match('/^[\x20-\x7E]+$/', $chunk) === 1,
            ];
        }

        return $chunks;
    }

    /**
     * 日本語と英数字・ASCII記号が混在する文字列をフォント切り替え（Helvetica / japanesefont）しながら連続描画
     *
     * @param  array{float, float, float}  $color
     */
    public function drawMixedText(
        CPDF $canvas,
        float $x,
        float $y,
        string $text,
        string $japaneseFont,
        float $size,
        array $color
    ): float {
        $chunks = $this->splitMixedText($text);
        $baseBaseline = $canvas->get_font_baseline($japaneseFont, $size);
        $currentX = $x;
        foreach ($chunks as $chunk) {
            $font = $chunk['is_ascii'] ? 'Helvetica' : $japaneseFont;
            $width = $canvas->get_text_width($chunk['text'], $font, $size);
            $yOffset = $baseBaseline - $canvas->get_font_baseline($font, $size);
            $canvas->text($currentX, $y + $yOffset, $chunk['text'], $font, $size, $color);
            $currentX += $width;
        }

        return $currentX - $x;
    }

    /**
     * 白抜き背景マスク付きの中央テキスト描画（複数行対応）
     *
     * @param  array{float, float, float}  $rgb
     */
    public function drawCenteredTextWithMask(
        CPDF $canvas,
        string $font,
        SiteMapPlacement $placement,
        float $x,
        float $y,
        float $w,
        float $h,
        array $rgb
    ): void {
        $text = trim($placement->presenter()->displayText());
        if ($text === '') {
            return;
        }

        $lines = explode("\n", $text);
        $lineCount = count($lines);

        // 文字サイズ自動決定
        if ($placement->font_size) {
            $fontSize = (float) $placement->font_size;
        } elseif (preg_match('/^[AB]\d+$/', $text)) {
            $fontSize = 6.2;
        } else {
            $maxChars = max(array_map(fn (string $l) => mb_strwidth($l, 'UTF-8') * 0.5, $lines));
            $fontSize = min(5.8, max(3.6, ($w - 2.0) / max(1.0, $maxChars)));
            if ($lineCount > 1) {
                $fontSize = min($fontSize, ($h - 2.0) / ($lineCount * 1.25));
            }
        }

        $lineHeight = $fontSize * 1.18;
        $totalTextH = $lineHeight * $lineCount;

        // 各行のチャンク分割と幅計測を1回のみ実行し、マスク算出と中央描画の両方で再利用する
        $measuredLines = [];
        $maxTextW = 0.0;
        foreach ($lines as $line) {
            $chunks = $this->splitMixedText($line);
            $chunkMeasurements = [];
            $lineWidth = 0.0;
            foreach ($chunks as $chunk) {
                $chunkFont = $chunk['is_ascii'] ? 'Helvetica' : $font;
                $chunkWidth = $canvas->get_text_width($chunk['text'], $chunkFont, $fontSize);
                $lineWidth += $chunkWidth;
                $chunkMeasurements[] = [
                    'text' => $chunk['text'],
                    'font' => $chunkFont,
                    'width' => $chunkWidth,
                ];
            }
            $measuredLines[] = [
                'width' => $lineWidth,
                'chunks' => $chunkMeasurements,
            ];
            if ($lineWidth > $maxTextW) {
                $maxTextW = $lineWidth;
            }
        }

        $maskW = min($w - 1.4, $maxTextW + 1.6);
        $maskH = min($h - 1.4, $totalTextH + 1.0);
        $maskX = $x + ($w - $maskW) / 2;
        $maskY = $y + ($h - $maskH) / 2;

        // 白抜き背景マスク
        $canvas->filled_rectangle($maskX, $maskY, max(1.0, $maskW), max(1.0, $maskH), [1.0, 1.0, 1.0]);

        // 各行の視覚的中心をオブジェクト中心 (y + h / 2) 基準で対称配置し、ベースラインY座標から描画位置を算出する
        $centerY = $y + $h / 2.0;
        $baselines = [
            $font => (float) $canvas->get_font_baseline($font, $fontSize),
            'Helvetica' => (float) $canvas->get_font_baseline('Helvetica', $fontSize),
        ];

        foreach ($measuredLines as $idx => $measuredLine) {
            $tx = $x + ($w - $measuredLine['width']) / 2.0;
            $lineCenterY = $centerY + ($idx - ($lineCount - 1) / 2.0) * $lineHeight;
            $baselineY = $lineCenterY + $fontSize * self::VISUAL_CENTER_BASELINE_RATIO;
            $currentX = $tx;
            foreach ($measuredLine['chunks'] as $chunk) {
                $drawY = $baselineY - $baselines[$chunk['font']];
                $canvas->text($currentX, $drawY, $chunk['text'], $chunk['font'], $fontSize, $rgb);
                $currentX += $chunk['width'];
            }
        }
    }
}
