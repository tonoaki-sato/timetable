<?php

namespace Tests\Unit\Support;

use App\Support\StaffNameNormalizer;
use PHPUnit\Framework\TestCase;

class StaffNameNormalizerTest extends TestCase
{
    public function test_format_name_normalizes_full_width_and_consecutive_spaces(): void
    {
        $this->assertSame('山田 太郎', StaffNameNormalizer::formatName('　山田　　太郎　'));
        $this->assertSame('佐藤 外亮', StaffNameNormalizer::formatName('  佐藤   外亮  '));
        $this->assertSame('鈴木一郎', StaffNameNormalizer::formatName('鈴木一郎'));
    }

    public function test_format_kana_converts_hiragana_and_half_width_katakana_and_handles_empty(): void
    {
        $this->assertNull(StaffNameNormalizer::formatKana(null));
        $this->assertNull(StaffNameNormalizer::formatKana(''));
        $this->assertNull(StaffNameNormalizer::formatKana('　  '));

        $this->assertSame('ヤマダ タロウ', StaffNameNormalizer::formatKana('やまだ　たろう'));
        $this->assertSame('スズキ ガク', StaffNameNormalizer::formatKana('ｽｽﾞｷ　ｶﾞｸ'));
        $this->assertSame('サトウ トノアキ', StaffNameNormalizer::formatKana('　さとう　とのあき　'));
    }

    public function test_comparison_key_strips_all_spaces_and_normalizes_characters(): void
    {
        $this->assertSame('', StaffNameNormalizer::comparisonKey(null));
        $this->assertSame('', StaffNameNormalizer::comparisonKey(''));

        $this->assertSame('山田太郎', StaffNameNormalizer::comparisonKey('山田 太郎'));
        $this->assertSame('山田太郎', StaffNameNormalizer::comparisonKey('山田　太郎'));
        $this->assertSame('山田太郎', StaffNameNormalizer::comparisonKey('山田太郎'));

        $this->assertSame('サトウガク', StaffNameNormalizer::comparisonKey('さとう がく'));
        $this->assertSame('サトウガク', StaffNameNormalizer::comparisonKey('ｻﾄｳ　ｶﾞｸ'));
        $this->assertSame('サトウガク', StaffNameNormalizer::comparisonKey('サトウガク'));
        $this->assertSame('abc123', StaffNameNormalizer::comparisonKey('ＡＢＣ　１２３'));
    }
}
