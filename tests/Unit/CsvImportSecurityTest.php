<?php

namespace Tests\Unit;

use App\Support\Csv\CsvCellSanitizer;
use App\Support\Csv\CsvImportOptions;
use App\Support\Csv\CsvImportReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CsvImportSecurityTest extends TestCase
{
    public function test_export_sanitization_neutralizes_all_formula_injection_vectors(): void
    {
        $this->assertSame('', CsvCellSanitizer::sanitizeForExport(null));
        $this->assertSame('', CsvCellSanitizer::sanitizeForExport(''));
        $this->assertSame('=1+1', ltrim(CsvCellSanitizer::sanitizeForExport('=1+1'), "'"));
        $this->assertSame("'=CMD|' /C calc'!A0", CsvCellSanitizer::sanitizeForExport("=CMD|' /C calc'!A0"));
        $this->assertSame("'+1+1", CsvCellSanitizer::sanitizeForExport('+1+1'));
        $this->assertSame("'-1+1", CsvCellSanitizer::sanitizeForExport('-1+1'));
        $this->assertSame("'@SUM(A1:A10)", CsvCellSanitizer::sanitizeForExport('@SUM(A1:A10)'));
        $this->assertSame("'\t=1+1", CsvCellSanitizer::sanitizeForExport("\t=1+1"));
        $this->assertSame("'\r=1+1", CsvCellSanitizer::sanitizeForExport("\r=1+1"));
        $this->assertSame("'\n=1+1", CsvCellSanitizer::sanitizeForExport("\n=1+1"));
        $this->assertSame("' =1+1", CsvCellSanitizer::sanitizeForExport(' =1+1'));
        $this->assertSame('通常の店舗名', CsvCellSanitizer::sanitizeForExport('通常の店舗名'));
    }

    public function test_import_reader_parses_rfc4180_multiline_cells_and_shift_jis(): void
    {
        // UTF-8 BOM + セル内改行 + ダブルクォートエスケープ
        $utf8BomCsv = "\xEF\xBB\xBF\"ID\",\"屋号\",\"メモ\"\r\n\"101\",\"保土ケ谷\"\"珈琲\"\"堂\",\"1行目\r\n2行目\"\r\n";
        $file = UploadedFile::fake()->createWithContent('rfc4180.csv', $utf8BomCsv);
        $rows = CsvImportReader::read($file);

        $this->assertCount(2, $rows);
        $this->assertSame(['ID', '屋号', 'メモ'], $rows[0]);
        $this->assertSame(['101', '保土ケ谷"珈琲"堂', "1行目\n2行目"], $rows[1]);

        // Shift-JIS (SJIS-win)
        $sjisCsv = mb_convert_encoding("屋号,備考\r\n宿場茶屋,問題なし\r\n", 'SJIS-win', 'UTF-8');
        $sjisFile = UploadedFile::fake()->createWithContent('sjis.csv', $sjisCsv);
        $sjisRows = CsvImportReader::read($sjisFile);
        $this->assertSame('宿場茶屋', $sjisRows[1][0]);
    }

    public function test_import_reader_rejects_null_bytes_and_binary_magic_headers(): void
    {
        $nullByteFile = UploadedFile::fake()->createWithContent('null.csv', "a,b\nfoo\x00bar,baz\n");
        try {
            CsvImportReader::read($nullByteFile);
            $this->fail('NULLバイト混入が拒否されませんでした。');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('csv_file', $e->errors());
        }

        foreach (['%PDF-1.7', "PK\x03\x04zipdata", "\x89PNG\r\n\x1A\n", "\x7FELFbinary", 'MZexe'] as $binaryPrefix) {
            $binaryFile = UploadedFile::fake()->createWithContent('fake.csv', $binaryPrefix.',test');
            try {
                CsvImportReader::read($binaryFile);
                $this->fail("バイナリヘッダが拒否されませんでした: {$binaryPrefix}");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('csv_file', $e->errors());
            }
        }
    }

    public function test_import_reader_enforces_csv_bomb_limits(): void
    {
        $options = new CsvImportOptions(maxRows: 3, maxColumns: 3, maxCellLength: 10, maxFileSizeKb: 64);

        // 行数上限超過
        $tooManyRows = UploadedFile::fake()->createWithContent('rows.csv', "a\nb\nc\nd\n");
        $this->assertThrows(fn () => CsvImportReader::read($tooManyRows, $options), ValidationException::class);

        // 列数上限超過
        $tooManyCols = UploadedFile::fake()->createWithContent('cols.csv', "a,b,c,d\n");
        $this->assertThrows(fn () => CsvImportReader::read($tooManyCols, $options), ValidationException::class);

        // 1セル文字数上限超過
        $tooLongCell = UploadedFile::fake()->createWithContent('cell.csv', "12345678901\n");
        $this->assertThrows(fn () => CsvImportReader::read($tooLongCell, $options), ValidationException::class);
    }

    public function test_cell_sanitizer_strips_bidi_and_control_chars_and_blocks_formulas_and_html(): void
    {
        // BiDi制御文字（U+202Eなど）と危険ASCII制御文字が除去されること
        $cleaned = CsvCellSanitizer::normalizeText("テスト\u{202E}店舗\x07名");
        $this->assertSame('テスト店舗名', $cleaned);

        // 数式起動パターンの拒否
        foreach (["=CMD|' /C calc'!A0", ' =1+1', '+SUM(1,2)', '-100', '@IMPORTXML', "\t=1+1", "\n=1+1"] as $payload) {
            $this->assertThrows(
                fn () => CsvCellSanitizer::sanitizeTextForImport($payload, '屋号', 2),
                ValidationException::class
            );
        }

        // HTMLタグ混入拒否
        $this->assertThrows(
            fn () => CsvCellSanitizer::sanitizeTextForImport('<script>alert(1)</script>', 'メモ', 2),
            ValidationException::class
        );

        // 電話番号ホワイトリスト検証と全角正規化
        $this->assertSame('045-123-4567', CsvCellSanitizer::sanitizePhoneForImport('０４５ー１２３－４５６７', '電話', 2));
        $this->assertThrows(
            fn () => CsvCellSanitizer::sanitizePhoneForImport('=0451234567', '電話', 2),
            ValidationException::class
        );
        $this->assertThrows(
            fn () => CsvCellSanitizer::sanitizePhoneForImport('045<script>', '電話', 2),
            ValidationException::class
        );

        // 数値検証
        $this->assertSame('1.5', CsvCellSanitizer::sanitizeNumericForImport('１.５', '区画数', 2, allowDecimal: true));
        $this->assertThrows(
            fn () => CsvCellSanitizer::sanitizeNumericForImport('=1+1', '数量', 2),
            ValidationException::class
        );
    }
}
