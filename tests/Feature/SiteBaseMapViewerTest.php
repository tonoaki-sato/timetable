<?php

namespace Tests\Feature;

use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\User;
use App\Services\SiteBaseMap\SvgBaseMapSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteBaseMapViewerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected FestivalEdition $edition;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->edition = FestivalEdition::factory()->create([
            'year' => 2026,
            'name' => '第34回 2026年本祭',
        ]);
    }

    /**
     * 未ログインユーザーはログイン画面にリダイレクトされる
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->edition->id,
        ]);
        $response = $this->get(route('site-maps.editor', $siteMap));

        $response->assertRedirect(route('login'));
    }

    /**
     * 白地図エディタ画面が正常に表示され、必要なDOM要素と専用Viteスクリプトが含まれる
     */
    public function test_editor_screen_renders_successfully_with_vite_script(): void
    {
        // 既存の白地図マスターレコードを作成
        $siteBaseMap = SiteBaseMap::create([
            'name' => '商店街平面図 260813版 A3 1/400',
            'cad_version' => '260813',
            'paper_size' => 'A3',
            'scale_ratio' => 26.000,
            'width_meters' => 118.80,
            'height_meters' => 168.00,
            'svg_path' => 'maps/shopping_street_base_map_260813.svg',
            'pdf_path' => 'maps/shopping_street_base_map_260813.pdf',
            'viewbox' => '0 0 842 1191',
            'is_default' => true,
            'is_active' => true,
        ]);

        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $siteBaseMap->id,
            'title' => 'ブース・設備配置図テスト',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('site-maps.editor', $siteMap));

        $response->assertStatus(200);

        // タイトルや白地図メタ情報
        $response->assertSee('ブース・設備配置図テスト');
        $response->assertSee('商店街平面図 260813版 A3 1/400');
        $response->assertSee('配置インスペクタ');

        // 主要なDOMコンテナ・ツールバーボタン
        $response->assertSee('id="site-map-editor-app"', false);
        $response->assertSee('id="site-map-canvas-container"', false);
        $response->assertSee('id="site-map-viewport"', false);
        $response->assertSee('id="btn-zoom-in"', false);
        $response->assertSee('id="btn-zoom-out"', false);
        $response->assertSee('id="btn-zoom-fit"', false);

        // 画面専用 Vite JavaScript のアセット読み込み検証（規約遵守）
        $response->assertSee('site-map-editor', false);

        // 厳格な CSP 検証: インライン script タグや onclick ハンドラが存在しないこと
        $content = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/onclick\s*=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/onload\s*=/i', $content);
        // 通常のインラインスクリプトブロック（<script>...</script>でsrcを持たないもの）がないことを確認
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $content);
    }

    /**
     * 白地図（SVGおよびJSON）内に旧ブース矩形枠線（1m×1.8m）が残存せず、クリーンであることを検証
     */
    public function test_base_map_svg_and_json_have_no_residual_booth_rectangles(): void
    {
        $svgPath = public_path('maps/shopping_street_base_map_260813.svg');
        $this->assertFileExists($svgPath);

        $svgContent = file_get_contents($svgPath);

        // 必須の建物名テキストが含まれていることを確認
        $this->assertStringContainsString('更地（旧ふとん池田屋）', $svgContent);
        $this->assertStringContainsString('国際会館', $svgContent);
        $this->assertStringContainsString('長島駐車場（旧北川駐車場）内', $svgContent);

        // 凡例外に 1m x 1.8m ブース矩形（幅 5.8〜6.6pt かつ 高さ 12.0〜13.0pt）の閉じたサブパスが存在しないことを検証
        preg_match_all('/(M\s+[^Z]+?\s*Z)/', $svgContent, $matches);
        $residualBoothCount = 0;

        foreach ($matches[1] as $subpath) {
            preg_match_all('/([-\d\.]+)\s+([-\d\.]+)/', $subpath, $ptMatches, PREG_SET_ORDER);
            if (count($ptMatches) >= 3) {
                $xs = array_map(fn ($p) => (float) $p[1], $ptMatches);
                $ys = array_map(fn ($p) => (float) $p[2], $ptMatches);
                $minX = min($xs);
                $minY = min($ys);
                $width = max($xs) - $minX;
                $height = max($ys) - $minY;

                if ($width >= 5.8 && $width <= 6.6 && $height >= 12.0 && $height <= 13.0) {
                    if ($minX > 105 || $minY > 180) {
                        $residualBoothCount++;
                    }
                }
            }
        }

        $this->assertSame(0, $residualBoothCount, '白地図SVG内に旧ブース矩形枠線（1m×1.8m）が残存してはならない');

        // JSONデータ側の検証
        $jsonPath = storage_path('app/site_map_base_20260927.json');
        if (file_exists($jsonPath)) {
            $jsonData = json_decode(file_get_contents($jsonPath), true);
            $this->assertIsArray($jsonData);
            $this->assertArrayHasKey('paths', $jsonData);

            $jsonResidualCount = 0;
            foreach ($jsonData['paths'] as $pathItem) {
                $d = $pathItem['d'] ?? '';
                preg_match_all('/(M\s+[^M]+)/i', $d, $subMatches);
                foreach ($subMatches[1] as $subpath) {
                    preg_match_all('/([-\d\.]+)\s+([-\d\.]+)/', $subpath, $ptMatches, PREG_SET_ORDER);
                    if (count($ptMatches) >= 3) {
                        $xs = array_map(fn ($p) => (float) $p[1], $ptMatches);
                        $ys = array_map(fn ($p) => (float) $p[2], $ptMatches);
                        $minX = min($xs);
                        $minY = min($ys);
                        $width = max($xs) - $minX;
                        $height = max($ys) - $minY;

                        if ($width >= 5.8 && $width <= 6.6 && $height >= 12.0 && $height <= 13.0) {
                            if ($minX > 105 || $minY > 180) {
                                $jsonResidualCount++;
                            }
                        }
                    }
                }
            }

            $this->assertSame(0, $jsonResidualCount, '白地図JSON内に旧ブース矩形枠線（1m×1.8m）が残存してはならない');
        }
    }

    /**
     * 白地図（SVGおよびJSON）内にPDF取り込み時の消し忘れ斜線ハッチングが残存せず、かつSVG/JSONが一致していることを検証
     */
    public function test_base_map_svg_and_json_have_no_residual_diagonal_hatch_lines(): void
    {
        $svgPath = public_path('maps/shopping_street_base_map_260813.svg');
        $jsonPath = storage_path('app/site_map_base_20260927.json');

        $this->assertFileExists($svgPath);
        $this->assertFileExists($jsonPath);

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->load($svgPath, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $this->assertTrue($loaded, '白地図SVGをXMLとしてパースできること');

        $svgDs = [];
        $svgHatchCount = 0;
        foreach ($dom->getElementsByTagName('path') as $pathEl) {
            $d = (string) $pathEl->getAttribute('d');
            $sw = (float) $pathEl->getAttribute('stroke-width');
            $svgDs[] = $d;

            if ($this->isResidualDiagonalHatchPath($d, $sw)) {
                $svgHatchCount++;
            }
        }

        $this->assertSame(0, $svgHatchCount, '白地図SVG内に消し忘れの斜線ハッチングが残存してはならない');

        $jsonData = json_decode((string) file_get_contents($jsonPath), true);
        $this->assertIsArray($jsonData);
        $this->assertArrayHasKey('paths', $jsonData);

        $jsonDs = [];
        $jsonHatchCount = 0;
        foreach ($jsonData['paths'] as $pathItem) {
            $d = (string) ($pathItem['d'] ?? '');
            $w = (float) ($pathItem['w'] ?? 0);
            $jsonDs[] = $d;

            if ($this->isResidualDiagonalHatchPath($d, $w)) {
                $jsonHatchCount++;
            }
        }

        $this->assertSame(0, $jsonHatchCount, '白地図JSON内に消し忘れの斜線ハッチングが残存してはならない');
        $this->assertCount(1373, $svgDs);
        $this->assertCount(1373, $jsonDs);
        $this->assertSame($svgDs, $jsonDs, '白地図SVGとJSONのパス配列が1対1で一致していること');

        // 削除済みの長島駐車場中央右寄り不要矩形が残存していないことを検証
        $removedNagashimaRect = 'M 205.32 899.16 L 238.50 899.16 L 238.50 886.74 L 205.32 886.74 Z M 238.50 899.16';
        $this->assertNotContains($removedNagashimaRect, $svgDs, '長島駐車場の不要矩形がSVGに残存してはならない');
        $this->assertNotContains($removedNagashimaRect, $jsonDs, '長島駐車場の不要矩形がJSONに残存してはならない');

        // 削除済みの長島駐車場テーブル・パイプ椅子図形（全8卓・48脚）が残存していないことを検証
        $removedNagashimaTableChairPaths = [
            'M 155.40 918.60 L 155.16 917.58 L 154.44 916.86 L 153.48 916.62 L 152.46 916.86 L 151.86 917.52',
            'M 151.38 916.62 L 151.38 912.48',
            'M 174.78 918.60 L 174.54 917.58 L 173.82 916.86 L 172.80 916.62 L 171.84 916.86 L 171.18 917.52',
            'M 183.18 916.62 L 183.18 912.48',
            'M 155.40 936.54 L 155.16 935.58 L 154.44 934.86 L 153.48 934.62 L 152.46 934.86 L 151.86 935.52',
            'M 215.70 934.62 L 215.70 930.42',
        ];
        foreach ($removedNagashimaTableChairPaths as $tableChairD) {
            $this->assertNotContains($tableChairD, $svgDs, "長島駐車場のテーブル・椅子図形 {$tableChairD} がSVGに残存してはならない");
            $this->assertNotContains($tableChairD, $jsonDs, "長島駐車場のテーブル・椅子図形 {$tableChairD} がJSONに残存してはならない");
        }

        // 削除済みのS&S前駐車場の不要な寸法線（縦・横の鍵線）が残存していないことを検証
        $removedSsDimensionLines = [
            'M 195.12 700.74 L 195.12 645.42',
            'M 98.70 708.54 L 188.58 708.54',
        ];
        foreach ($removedSsDimensionLines as $lineD) {
            $this->assertNotContains($lineD, $svgDs, "不要な寸法線 {$lineD} がSVGに残存してはならない");
            $this->assertNotContains($lineD, $jsonDs, "不要な寸法線 {$lineD} がJSONに残存してはならない");
        }

        // ラベルの整合性（テキストおよび座標）と削除済みテキストの非残存を検証
        $svgLabels = [];
        $svgLabelEntries = [];
        foreach ($dom->getElementsByTagName('text') as $textEl) {
            $text = trim((string) $textEl->textContent);
            $svgLabels[] = $text;
            $svgLabelEntries[] = [
                'text' => $text,
                'x' => round((float) $textEl->getAttribute('x'), 2),
                'y' => round((float) $textEl->getAttribute('y'), 2),
            ];
        }
        $jsonLabels = array_map(
            fn (array $lbl): string => trim((string) ($lbl['text'] ?? '')),
            $jsonData['labels'] ?? []
        );
        $jsonLabelEntries = array_map(
            fn (array $lbl): array => [
                'text' => trim((string) ($lbl['text'] ?? '')),
                'x' => round((float) ($lbl['x'] ?? 0), 2),
                'y' => round((float) ($lbl['y'] ?? 0), 2),
            ],
            $jsonData['labels'] ?? []
        );

        $this->assertCount(80, $svgLabels);
        $this->assertCount(80, $jsonLabels);
        $this->assertSame($svgLabels, $jsonLabels, '白地図SVGとJSONのラベル配列が1対1で一致していること');
        $this->assertSame($svgLabelEntries, $jsonLabelEntries, '白地図SVGとJSONのラベルテキスト・座標が1対1で一致していること');
        $this->assertNotContains('(手洗い建物内対応)', $svgLabels, '不要なラベルがSVGに残存してはならない');
        $this->assertNotContains('(手洗い建物内対応)', $jsonLabels, '不要なラベルがJSONに残存してはならない');
        $this->assertNotContains('テーブル　L1800　　　8台', $svgLabels, '不要なテーブルラベルがSVGに残存してはならない');
        $this->assertNotContains('テーブル　L1800　　　8台', $jsonLabels, '不要なテーブルラベルがJSONに残存してはならない');
        $this->assertNotContains('パイプ椅子　　　　　48脚', $svgLabels, '不要なパイプ椅子ラベルがSVGに残存してはならない');
        $this->assertNotContains('パイプ椅子　　　　　48脚', $jsonLabels, '不要なパイプ椅子ラベルがJSONに残存してはならない');

        // 旧名称がSVG/JSONに残存していないことを検証
        foreach (['アパート', '旧タカオクリニック', '鈴木邸', 'Hermonia', '斎藤邸', 'ｽｰﾌﾟｶﾚｰｻﾆｰ', 'スープカレーサニー'] as $oldLabel) {
            $this->assertNotContains($oldLabel, $svgLabels, "旧ラベル「{$oldLabel}」がSVGに残存してはならない");
            $this->assertNotContains($oldLabel, $jsonLabels, "旧ラベル「{$oldLabel}」がJSONに残存してはならない");
        }

        // 新名称6件が各1件ずつ存在し、SVG/JSONの両方で期待座標と一致することを検証
        $expectedUpdatedLabels = [
            '帷子ハウス' => ['x' => 630.18, 'y' => 430.20],
            'SHOKEN Residence' => ['x' => 582.00, 'y' => 216.54],
            'Nステージ保土ヶ谷' => ['x' => 599.18, 'y' => 768.30],
            'Harmonia' => ['x' => 749.70, 'y' => 315.42],
            '更地（旧斎藤邸）' => ['x' => 749.70, 'y' => 363.84],
            'TSUKIGUI' => ['x' => 378.06, 'y' => 572.64],
        ];
        foreach ($expectedUpdatedLabels as $labelText => $coords) {
            $svgMatches = array_values(array_filter($svgLabelEntries, fn (array $entry): bool => $entry['text'] === $labelText));
            $jsonMatches = array_values(array_filter($jsonLabelEntries, fn (array $entry): bool => $entry['text'] === $labelText));

            $this->assertCount(1, $svgMatches, "新ラベル「{$labelText}」がSVGに1件存在すること");
            $this->assertCount(1, $jsonMatches, "新ラベル「{$labelText}」がJSONに1件存在すること");
            $this->assertSame($coords['x'], $svgMatches[0]['x'], "新ラベル「{$labelText}」のSVG X座標が一致すること");
            $this->assertSame($coords['y'], $svgMatches[0]['y'], "新ラベル「{$labelText}」のSVG Y座標が一致すること");
            $this->assertSame($coords['x'], $jsonMatches[0]['x'], "新ラベル「{$labelText}」のJSON X座標が一致すること");
            $this->assertSame($coords['y'], $jsonMatches[0]['y'], "新ラベル「{$labelText}」のJSON Y座標が一致すること");
        }

        // ストークマンション直下に4行のテナント・設備ラベルが順序通り追加されていることを検証
        $stokeIndex = array_search('ストークマンション', $svgLabels, true);
        $this->assertIsInt($stokeIndex);
        $this->assertSame(
            ['スロープ', 'クリーニングネオ２１', 'キクバル', 'はらぺこらいおん'],
            array_slice($svgLabels, $stokeIndex + 1, 4)
        );

        // 誤削除されてはならない正当な斜線構造線および駐車場区画線が保持されていることを検証
        $preservedLines = [
            'M 69.30 954.42 L 77.70 962.82',
            'M 95.40 897.12 L 60.84 881.22',
            'M 77.04 915.00 L 309.72 915.00',
            'M 160.02 949.62 L 160.02 916.08 L 175.56 916.08',
            'M 176.64 949.62 L 176.64 916.08 L 192.18 916.08',
        ];
        foreach ($preservedLines as $lineD) {
            $this->assertContains($lineD, $svgDs, "正当な構造線 {$lineD} がSVGに保持されていること");
            $this->assertContains($lineD, $jsonDs, "正当な構造線 {$lineD} がJSONに保持されていること");
        }
    }

    /**
     * 消し忘れ斜線ハッチング（stroke-width 0.42、単一線分、長さ8pt以下、45°±3°または135°±3°）を判定
     */
    private function isResidualDiagonalHatchPath(string $d, float $strokeWidth): bool
    {
        if (abs($strokeWidth - 0.42) > 0.01) {
            return false;
        }

        if (preg_match('/^M\s+([-\d.]+)\s+([-\d.]+)\s+L\s+([-\d.]+)\s+([-\d.]+)$/', trim($d), $matches) !== 1) {
            return false;
        }

        $dx = (float) $matches[3] - (float) $matches[1];
        $dy = (float) $matches[4] - (float) $matches[2];
        $length = hypot($dx, $dy);

        if ($length <= 0.01 || $length > 8.0) {
            return false;
        }

        $angle = fmod(rad2deg(atan2($dy, $dx)) + 360.0, 180.0);

        return ($angle >= 42.0 && $angle <= 48.0) || ($angle >= 132.0 && $angle <= 138.0);
    }

    /**
     * キッズ村（イコット広場）白地図SVG/PDFが存在し、構造・必須ラベル・食品衛生凡例除外・サニタイズ準拠を満たすことを検証
     */
    public function test_kids_village_base_map_svg_is_valid_clean_and_sanitizable(): void
    {
        $svgPath = public_path('maps/kids_village_base_map_261216.svg');
        $pdfPath = public_path('maps/kids_village_base_map_261216.pdf');

        $this->assertFileExists($svgPath);
        $this->assertFileExists($pdfPath);
        $this->assertStringStartsWith('%PDF-', (string) file_get_contents($pdfPath));

        $svgContent = (string) file_get_contents($svgPath);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadXML($svgContent, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $this->assertTrue($loaded, 'キッズ村白地図SVGをXMLとしてパースできること');

        $root = $dom->documentElement;
        $this->assertNotNull($root);
        $this->assertSame('0 0 842 1191', $root->getAttribute('viewBox'));
        $this->assertSame('geometricPrecision', $root->getAttribute('shape-rendering'));
        $this->assertSame('geometricPrecision', $root->getAttribute('text-rendering'));

        $groupIds = [];
        foreach ($dom->getElementsByTagName('g') as $group) {
            if ($group->hasAttribute('id')) {
                $groupIds[] = $group->getAttribute('id');
            }
        }
        $this->assertContains('base-map-cad-lines', $groupIds);
        $this->assertContains('base-map-building-labels', $groupIds);

        $labels = [];
        foreach ($dom->getElementsByTagName('text') as $textEl) {
            $labels[] = trim((string) $textEl->textContent);
        }

        foreach ([
            'イコット広場（キッズ村会場）',
            'フェンス',
            'ビオトープ（ビオガーデン）',
            '出入口',
            'イコットハウス',
            '第三自転車',
            '駐車場',
            '遍照寺',
            'セント・メリー幼稚園',
            '横浜銀行',
            '横浜銀行駐車場',
            '砂川ビル',
            '横濱美人ジャンヌ',
            '保土ケ谷法人会',
            'ライオンズプラザ保土ヶ谷',
            'ハックドラッグ',
            'コルサム保土ヶ谷',
            '小野江眼科',
            'イーアイ',
            'メゾン',
            '月見台',
            'La Vita',
            'Felice',
            'あだち小児科',
            '藤田荘',
            '保土ヶ谷宿場まつり　キッズ村（イコット広場）　平面図　1/400　A3',
        ] as $expectedLabel) {
            $this->assertContains($expectedLabel, $labels, "必須ラベル「{$expectedLabel}」が含まれていること");
        }

        // 旧校舎・食品衛生凡例および危険要素が含まれないこと
        $this->assertStringNotContainsString('旧校舎', $svgContent);
        $this->assertStringNotContainsString('調理を行う屋外飲食', $svgContent);
        $this->assertStringNotContainsString('手洗い設備設置', $svgContent);
        $this->assertStringNotContainsString('<script', strtolower($svgContent));
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $svgContent);

        // SvgBaseMapSanitizer で正常抽出できること
        $sanitized = app(SvgBaseMapSanitizer::class)->sanitizeAndExtract($svgContent);
        $this->assertSame('0 0 842 1191', $sanitized['viewbox']);
    }
}
