<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\User;
use App\Services\SiteBaseMap\SvgBaseMapSanitizer;
use App\Services\SiteMapPdf\BaseMapVectorRenderer;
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
     * 白地図SVG内に旧ブース矩形枠線（1m×1.8m）が残存せず、クリーンであることを検証
     */
    public function test_base_map_svg_has_no_residual_booth_rectangles(): void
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
    }

    /**
     * 白地図SVG内にPDF取り込み時の消し忘れ斜線ハッチングが残存せず、ラベル・構造線が期待通りであることを検証
     */
    public function test_base_map_svg_has_no_residual_diagonal_hatch_lines(): void
    {
        $svgPath = public_path('maps/shopping_street_base_map_260813.svg');

        $this->assertFileExists($svgPath);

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
        $this->assertCount(1373, $svgDs);

        // 削除済みの長島駐車場中央右寄り不要矩形が残存していないことを検証
        $removedNagashimaRect = 'M 205.32 899.16 L 238.50 899.16 L 238.50 886.74 L 205.32 886.74 Z M 238.50 899.16';
        $this->assertNotContains($removedNagashimaRect, $svgDs, '長島駐車場の不要矩形がSVGに残存してはならない');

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
        }

        // 削除済みのS&S前駐車場の不要な寸法線（縦・横の鍵線）が残存していないことを検証
        $removedSsDimensionLines = [
            'M 195.12 700.74 L 195.12 645.42',
            'M 98.70 708.54 L 188.58 708.54',
        ];
        foreach ($removedSsDimensionLines as $lineD) {
            $this->assertNotContains($lineD, $svgDs, "不要な寸法線 {$lineD} がSVGに残存してはならない");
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

        $this->assertCount(80, $svgLabels);
        $this->assertNotContains('(手洗い建物内対応)', $svgLabels, '不要なラベルがSVGに残存してはならない');
        $this->assertNotContains('テーブル　L1800　　　8台', $svgLabels, '不要なテーブルラベルがSVGに残存してはならない');
        $this->assertNotContains('パイプ椅子　　　　　48脚', $svgLabels, '不要なパイプ椅子ラベルがSVGに残存してはならない');

        // 旧名称がSVGに残存していないことを検証
        foreach (['アパート', '旧タカオクリニック', '鈴木邸', 'Hermonia', '斎藤邸', 'ｽｰﾌﾟｶﾚｰｻﾆｰ', 'スープカレーサニー'] as $oldLabel) {
            $this->assertNotContains($oldLabel, $svgLabels, "旧ラベル「{$oldLabel}」がSVGに残存してはならない");
        }

        // 新名称6件が各1件ずつ存在し、SVG上で期待座標と一致することを検証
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

            $this->assertCount(1, $svgMatches, "新ラベル「{$labelText}」がSVGに1件存在すること");
            $this->assertSame($coords['x'], $svgMatches[0]['x'], "新ラベル「{$labelText}」のSVG X座標が一致すること");
            $this->assertSame($coords['y'], $svgMatches[0]['y'], "新ラベル「{$labelText}」のSVG Y座標が一致すること");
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
        }
    }

    /**
     * 旧JSONファイルが存在しない状態でも、商店街ブース・設備配置図PDFがSVGから正常生成されることを検証
     */
    public function test_shopping_street_booth_facility_pdf_renders_from_svg_without_json_file(): void
    {
        $this->assertFileDoesNotExist(storage_path('app/site_map_base_20260927.json'));

        $siteBaseMap = SiteBaseMap::create([
            'name' => '商店街平面図 260813版 A3 1/400',
            'cad_version' => '260813',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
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
            'title' => '商店街ブース・設備配置図',
        ]);

        $area = Area::factory()->create();
        $waterMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $area->id,
            'name' => '手洗い設備1',
            'category' => BoothFacilityCategory::WaterSupply->value,
        ]);

        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $waterMaster->id,
            'shape' => SiteMapShape::WaterSupply->value,
            'pos_x' => 300.0,
            'pos_y' => 400.0,
            'width' => 14.0,
            'height' => 14.0,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('site-maps.pdf', $siteMap));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $pdfBinary = (string) $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBinary);
        $this->assertGreaterThan(20000, strlen($pdfBinary));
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

    /**
     * 複製版商店街白地図（261227版）SVG/PDFで「Nステージ保土ヶ谷」が「TheParkMaison」へ修正され、
     * 構造・サニタイズ・食品衛生凡例判定・ベクターPDF出力が正常動作することを検証
     */
    public function test_duplicated_shopping_street_261227_base_map_svg_and_pdf_have_the_park_maison_and_water_legend(): void
    {
        $svgPath = public_path('maps/shopping_street_base_map_261227.svg');
        $pdfPath = public_path('maps/shopping_street_base_map_261227.pdf');

        $this->assertFileExists($svgPath);
        $this->assertFileExists($pdfPath);

        $pdfOriginal = (string) file_get_contents($pdfPath);
        $this->assertStringStartsWith('%PDF-', $pdfOriginal);
        $this->assertGreaterThan(20000, strlen($pdfOriginal));

        $svgContent = (string) file_get_contents($svgPath);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadXML($svgContent, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $this->assertTrue($loaded, '261227版白地図SVGをXMLとしてパースできること');

        $root = $dom->documentElement;
        $this->assertNotNull($root);
        $this->assertSame('0 0 842 1191', $root->getAttribute('viewBox'));
        $this->assertSame('geometricPrecision', $root->getAttribute('shape-rendering'));
        $this->assertSame('geometricPrecision', $root->getAttribute('text-rendering'));

        $paths = $dom->getElementsByTagName('path');
        $this->assertSame(1373, $paths->length);
        $hatchCount = 0;
        foreach ($paths as $pathEl) {
            if ($this->isResidualDiagonalHatchPath((string) $pathEl->getAttribute('d'), (float) $pathEl->getAttribute('stroke-width'))) {
                $hatchCount++;
            }
        }
        $this->assertSame(0, $hatchCount, '261227版白地図SVG内に消し忘れの斜線ハッチングが残存してはならない');

        // 凡例外に 1m x 1.8m ブース矩形が残存しないこと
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
                if ($width >= 5.8 && $width <= 6.6 && $height >= 12.0 && $height <= 13.0 && ($minX > 105 || $minY > 180)) {
                    $residualBoothCount++;
                }
            }
        }
        $this->assertSame(0, $residualBoothCount, '261227版白地図SVG内に旧ブース矩形枠線が残存してはならない');

        $labelEntries = [];
        foreach ($dom->getElementsByTagName('text') as $textEl) {
            $labelEntries[] = [
                'text' => trim((string) $textEl->textContent),
                'x' => round((float) $textEl->getAttribute('x'), 2),
                'y' => round((float) $textEl->getAttribute('y'), 2),
            ];
        }
        $this->assertCount(80, $labelEntries);

        $labels = array_column($labelEntries, 'text');
        $this->assertNotContains('Nステージ保土ヶ谷', $labels);
        $this->assertNotContains('Nステージ保土ケ谷', $labels);

        $parkMaisonMatches = array_values(array_filter(
            $labelEntries,
            static fn (array $entry): bool => $entry['text'] === 'TheParkMaison'
        ));
        $this->assertCount(1, $parkMaisonMatches);
        $this->assertSame(599.18, $parkMaisonMatches[0]['x']);
        $this->assertSame(768.30, $parkMaisonMatches[0]['y']);

        $sanitized = app(SvgBaseMapSanitizer::class)->sanitizeAndExtract($svgContent);
        $this->assertSame('0 0 842 1191', $sanitized['viewbox']);

        $renderer = app(BaseMapVectorRenderer::class);
        $map261227 = SiteBaseMap::create([
            'name' => '商店街平面図 261227版 A3 1/400',
            'cad_version' => '261227',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.80,
            'height_meters' => 168.00,
            'svg_path' => 'maps/shopping_street_base_map_261227.svg',
            'pdf_path' => 'maps/shopping_street_base_map_261227.pdf',
            'viewbox' => '0 0 842 1191',
            'is_default' => true,
            'is_active' => true,
        ]);
        $map260813 = new SiteBaseMap(['svg_path' => 'maps/shopping_street_base_map_260813.svg']);
        $map261216 = new SiteBaseMap(['svg_path' => 'maps/kids_village_base_map_261216.svg']);

        $this->assertTrue($renderer->hasWaterSupplyLegend($map261227));
        $this->assertTrue($renderer->hasWaterSupplyLegend($map260813));
        $this->assertFalse($renderer->hasWaterSupplyLegend($map261216));

        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $map261227->id,
            'title' => '商店街261227版ブース・設備配置図',
        ]);
        $area = Area::factory()->create();
        $waterMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $area->id,
            'name' => '手洗い設備1',
            'category' => BoothFacilityCategory::WaterSupply->value,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $waterMaster->id,
            'shape' => SiteMapShape::WaterSupply->value,
            'pos_x' => 300.0,
            'pos_y' => 400.0,
            'width' => 14.0,
            'height' => 14.0,
        ]);

        $response = $this->actingAs($this->user)->get(route('site-maps.pdf', $siteMap));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $pdfBinary = (string) $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBinary);
        $this->assertGreaterThan(20000, strlen($pdfBinary));
    }

    /**
     * 複製版商店街白地図（261228版）SVG/PDFで西村アパート内3店舗の境界線・括弧・再配置ラベルが反映され、
     * 構造・サニタイズ・食品衛生凡例判定・ベクターPDF出力が正常動作することを検証
     */
    public function test_duplicated_shopping_street_261228_base_map_svg_and_pdf_have_nishimura_apartment_shop_boundaries(): void
    {
        $svgPath = public_path('maps/shopping_street_base_map_261228.svg');
        $pdfPath = public_path('maps/shopping_street_base_map_261228.pdf');

        $this->assertFileExists($svgPath);
        $this->assertFileExists($pdfPath);

        $pdfOriginal = (string) file_get_contents($pdfPath);
        $this->assertStringStartsWith('%PDF-', $pdfOriginal);
        $this->assertGreaterThan(20000, strlen($pdfOriginal));

        $svgContent = (string) file_get_contents($svgPath);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadXML($svgContent, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $this->assertTrue($loaded, '261228版白地図SVGをXMLとしてパースできること');

        $root = $dom->documentElement;
        $this->assertNotNull($root);
        $this->assertSame('0 0 842 1191', $root->getAttribute('viewBox'));
        $this->assertSame('geometricPrecision', $root->getAttribute('shape-rendering'));
        $this->assertSame('geometricPrecision', $root->getAttribute('text-rendering'));

        $paths = $dom->getElementsByTagName('path');
        $this->assertSame(1433, $paths->length);
        $hatchCount = 0;
        $foundBoundaries = [];
        $foundBracketMain = false;
        $foundBracketTick = false;
        $foundLionsBoundaries = [];
        $foundLionsBracketMain = false;
        $foundLionsBracketTick = false;
        $foundOldKitagawaXbox = [];
        $foundKitagawaPaths = [];
        $foundOldNiceUrbanDiags = [];
        $foundNiceUrbanPaths = [];
        $foundOldParkHomesXbox = [];
        $foundParkHomesPaths = [];
        $foundRemovedRightColPaths = [];
        $foundAddedRightColPaths = [];
        $foundOldHstPaths = [];
        $foundHstPaths = [];
        $foundOldVillaXbox = [];
        $foundVillaPaths = [];
        $foundStokePaths = [];
        $expectedLionsBoundaryDs = [
            'M 286.68 459.12 L 302.82 459.12',
            'M 286.68 488.16 L 309.72 488.16',
            'M 286.68 517.20 L 309.72 517.20',
            'M 286.68 546.24 L 309.72 546.24',
            'M 286.68 575.28 L 302.82 575.28',
        ];
        $oldKitagawaXboxDs = [
            'M 302.82 833.52 L 309.72 833.52 L 302.82 795.48',
            'M 309.72 795.48 L 302.82 833.52',
            'M 302.82 795.48 L 309.72 795.48',
        ];
        $expectedKitagawaDs = [
            'M 192.00 746.10 L 192.00 795.48 L 309.72 795.48',
            'M 72.00 746.10 L 72.00 805.00 L 192.00 805.00 L 192.00 795.48',
            'M 41.10 879.84 L 41.10 805.00 L 112.00 805.00 L 112.00 879.84',
            'M 195.00 879.84 L 195.00 833.52 L 309.72 833.52',
            'M 116.00 844.00 L 116.00 879.84',
            'M 134.00 844.00 L 134.00 879.84',
            'M 152.00 844.00 L 152.00 879.84',
            'M 170.00 844.00 L 170.00 879.84',
        ];
        $oldNiceUrbanDiagDs = [
            'M 309.72 1065.84 L 302.82 1005.36',
            'M 309.72 1005.36 L 302.82 1065.84',
        ];
        $expectedNiceUrbanDs = [
            'M 286.68 970.00 L 309.72 970.00',
            'M 286.68 998.46 L 309.72 998.46',
            'M 286.68 1005.36 L 302.82 1005.36',
            'M 286.68 1043.34 L 309.72 1043.34',
            'M 286.68 1065.84 L 302.82 1065.84',
            'M 309.72 1043.34 L 302.82 1005.36',
            'M 309.72 1005.36 L 302.82 1043.34',
            'M 309.72 1065.84 L 302.82 1043.34',
            'M 309.72 1043.34 L 302.82 1065.84',
            'M 234.00 959.80 L 230.50 959.80 L 230.50 1063.70 L 234.00 1063.70',
            'M 230.50 1011.75 L 227.50 1011.75',
            'M 658.32 143.28 L 674.46 143.28',
        ];
        $oldParkHomesXboxDs = [
            'M 367.80 989.28 L 374.70 989.28',
            'M 374.70 953.22 L 367.80 989.28',
            'M 374.70 989.28 L 367.80 953.22',
        ];
        $expectedParkHomesDs = [
            'M 367.80 978.00 L 393.18 978.00',
            'M 367.80 1014.00 L 393.18 1014.00',
            'M 367.80 1030.00 L 393.18 1030.00',
            'M 367.80 1048.00 L 393.18 1048.00',
            'M 374.70 978.00 L 367.80 1014.00',
            'M 374.70 1014.00 L 367.80 978.00',
            'M 374.70 1014.00 L 367.80 1030.00',
            'M 374.70 1030.00 L 367.80 1014.00',
            'M 374.70 1030.00 L 374.70 1048.00',
            'M 435.00 955.30 L 438.50 955.30 L 438.50 1045.90 L 435.00 1045.90',
            'M 438.50 1000.60 L 441.50 1000.60',
        ];
        $removedRightColDs = [
            'M 739.44 357.96 L 746.34 357.96',
            'M 746.34 338.94 L 739.44 357.96',
            'M 746.34 357.96 L 739.44 338.94',
            'M 658.32 377.64 L 681.36 403.56',
            'M 681.36 377.64 L 658.32 403.56',
            'M 681.36 1075.02 L 681.36 98.16',
            'M 682.02 1075.74 L 682.02 403.50',
            'M 690.24 1075.02 L 690.24 407.04',
            'M 691.32 1075.02 L 691.32 407.04',
            'M 691.98 1061.64 L 691.98 407.64',
            'M 693.36 1061.64 L 693.36 407.64',
            'M 658.32 552.84 L 681.36 552.84',
            'M 658.32 579.12 L 681.36 579.12',
        ];
        $expectedRightColAddedDs = [
            'M 681.36 377.64 L 681.36 98.16',
            'M 681.36 552.84 L 681.36 403.56',
            'M 681.36 1075.02 L 681.36 579.12',
            'M 682.02 552.84 L 682.02 403.50',
            'M 682.02 1075.74 L 682.02 579.12',
            'M 690.24 552.84 L 690.24 407.04',
            'M 690.24 1075.02 L 690.24 579.12',
            'M 691.32 552.84 L 691.32 407.04',
            'M 691.32 1075.02 L 691.32 579.12',
            'M 691.98 552.84 L 691.98 407.64',
            'M 691.98 1061.64 L 691.98 579.12',
            'M 693.36 552.84 L 693.36 407.64',
            'M 693.36 1061.64 L 693.36 579.12',
            'M 658.32 552.84 L 693.36 552.84',
            'M 658.32 579.12 L 693.36 579.12',
        ];
        $oldHstDs = [
            'M 739.44 620.00 L 764.76 620.00',
            'M 746.34 639.18 L 746.34 651.66',
        ];
        $expectedHstPaths = [
            'M 739.44 613.00 L 764.76 613.00',
            'M 739.44 628.00 L 764.76 628.00',
            'M 746.34 613.00 L 739.44 628.00',
            'M 746.34 628.00 L 739.44 613.00',
            'M 746.34 628.00 L 746.34 639.18',
            'M 791.50 591.00 L 794.00 591.00 L 794.00 637.20 L 791.50 637.20',
            'M 794.00 614.10 L 796.50 614.10',
        ];
        $oldVillaXboxDs = [
            'M 674.46 866.28 L 681.36 866.28',
            'M 674.46 854.88 L 681.36 854.88',
            'M 681.36 854.88 L 674.46 866.28',
            'M 681.36 866.28 L 674.46 854.88',
            'M 674.46 943.44 L 681.36 943.44',
            'M 674.46 935.16 L 681.36 935.16 L 674.46 943.44',
            'M 681.36 943.44 L 674.46 935.16',
        ];
        $expectedVillaDs = [
            'M 658.32 854.88 L 681.36 854.88',
            'M 658.32 884.00 L 681.36 884.00',
            'M 658.32 908.00 L 681.36 908.00',
            'M 658.32 935.16 L 681.36 935.16',
            'M 658.32 943.44 L 681.36 943.44',
            'M 658.32 935.16 L 658.32 943.44',
            'M 661.20 935.16 L 661.20 943.44',
            'M 664.08 935.16 L 664.08 943.44',
            'M 666.96 935.16 L 666.96 943.44',
            'M 669.84 935.16 L 669.84 943.44',
            'M 672.72 935.16 L 672.72 943.44',
            'M 675.60 935.16 L 675.60 943.44',
            'M 678.48 935.16 L 678.48 943.44',
            'M 679.50 939.30 L 661.00 939.30',
            'M 663.50 937.30 L 661.00 939.30 L 663.50 941.30',
            'M 578.00 799.30 L 574.50 799.30 L 574.50 953.80 L 578.00 953.80',
            'M 574.50 876.55 L 571.50 876.55',
        ];
        $expectedStokeDs = [
            'M 746.34 862.62 L 764.76 862.62',
            'M 746.34 931.50 L 764.76 931.50',
            'M 746.34 952.14 L 764.76 952.14',
            'M 739.44 897.00 L 764.76 897.00',
            'M 739.44 982.00 L 764.76 982.00',
            'M 793.00 823.20 L 795.50 823.20 L 795.50 1008.50 L 793.00 1008.50',
            'M 795.50 915.85 L 798.00 915.85',
        ];
        foreach ($paths as $pathEl) {
            $d = (string) $pathEl->getAttribute('d');
            if ($this->isResidualDiagonalHatchPath($d, (float) $pathEl->getAttribute('stroke-width'))) {
                $hatchCount++;
            }
            if (
                in_array($d, ['M 367.80 393.92 L 393.18 393.92', 'M 367.80 416.50 L 393.18 416.50'], true)
                && $pathEl->getAttribute('stroke-dasharray') === '2.5 1.5'
            ) {
                $foundBoundaries[] = $d;
            }
            if ($d === 'M 424.00 373.50 L 427.50 373.50 L 427.50 436.90 L 424.00 436.90') {
                $foundBracketMain = true;
            }
            if ($d === 'M 427.50 405.21 L 430.50 405.21') {
                $foundBracketTick = true;
            }
            if (in_array($d, $expectedLionsBoundaryDs, true) && $pathEl->getAttribute('stroke-dasharray') === '2.5 1.5') {
                $foundLionsBoundaries[] = $d;
            }
            if ($d === 'M 240.00 375.50 L 236.50 375.50 L 236.50 593.90 L 240.00 593.90') {
                $foundLionsBracketMain = true;
            }
            if ($d === 'M 236.50 484.70 L 233.50 484.70') {
                $foundLionsBracketTick = true;
            }
            if (in_array($d, $oldKitagawaXboxDs, true)) {
                $foundOldKitagawaXbox[] = $d;
            }
            if (in_array($d, $expectedKitagawaDs, true)) {
                $foundKitagawaPaths[] = $d;
            }
            if (in_array($d, $oldNiceUrbanDiagDs, true)) {
                $foundOldNiceUrbanDiags[] = $d;
            }
            if (in_array($d, $expectedNiceUrbanDs, true)) {
                $foundNiceUrbanPaths[] = $d;
            }
            if (in_array($d, $oldParkHomesXboxDs, true)) {
                $foundOldParkHomesXbox[] = $d;
            }
            if (in_array($d, $expectedParkHomesDs, true)) {
                $foundParkHomesPaths[] = $d;
            }
            if (in_array($d, $removedRightColDs, true)) {
                $foundRemovedRightColPaths[] = $d;
            }
            if (in_array($d, $expectedRightColAddedDs, true)) {
                $foundAddedRightColPaths[] = $d;
            }
            if (in_array($d, $oldHstDs, true)) {
                $foundOldHstPaths[] = $d;
            }
            if (in_array($d, $expectedHstPaths, true)) {
                $foundHstPaths[] = $d;
            }
            if (in_array($d, $oldVillaXboxDs, true)) {
                $foundOldVillaXbox[] = $d;
            }
            if (in_array($d, $expectedVillaDs, true)) {
                $foundVillaPaths[] = $d;
            }
            if (in_array($d, $expectedStokeDs, true)) {
                $foundStokePaths[] = $d;
            }
        }
        $this->assertSame(0, $hatchCount, '261228版白地図SVG内に消し忘れの斜線ハッチングが残存してはならない');
        $this->assertEqualsCanonicalizing([
            'M 367.80 393.92 L 393.18 393.92',
            'M 367.80 416.50 L 393.18 416.50',
        ], $foundBoundaries);
        $this->assertTrue($foundBracketMain, '西村アパートの右側括弧パスが存在すること');
        $this->assertTrue($foundBracketTick, '西村アパートの右側括弧ティックパスが存在すること');
        $this->assertEqualsCanonicalizing($expectedLionsBoundaryDs, $foundLionsBoundaries);
        $this->assertTrue($foundLionsBracketMain, 'ライオンズマンションの左側括弧パスが存在すること');
        $this->assertTrue($foundLionsBracketTick, 'ライオンズマンションの左側括弧ティックパスが存在すること');
        $this->assertSame([], $foundOldKitagawaXbox, '北川製粉所の旧X枠3パスが削除されていること');
        $this->assertEqualsCanonicalizing($expectedKitagawaDs, $foundKitagawaPaths);
        $this->assertSame([], $foundOldNiceUrbanDiags, 'ナイスアーバンの旧大X枠斜線2本が削除されていること');
        $this->assertEqualsCanonicalizing($expectedNiceUrbanDs, $foundNiceUrbanPaths);
        $this->assertSame([], $foundOldParkHomesXbox, '保土ヶ谷パークホームズの旧X枠3パスが削除されていること');
        $this->assertEqualsCanonicalizing($expectedParkHomesDs, $foundParkHomesPaths);
        $this->assertSame([], $foundRemovedRightColPaths, '更地（旧斎藤邸）・帷子ハウス上×印および分割前の右列縦線・未延長横線が削除されていること');
        $this->assertEqualsCanonicalizing($expectedRightColAddedDs, $foundAddedRightColPaths);
        $this->assertSame([], $foundOldHstPaths, '内藤邸通路に掛かっていた旧HSTⅡ2106パスが削除されていること');
        $this->assertEqualsCanonicalizing($expectedHstPaths, $foundHstPaths);
        $this->assertSame([], $foundOldVillaXbox, 'ヴィラソレイユの旧X枠7パスが削除されていること');
        $this->assertEqualsCanonicalizing($expectedVillaDs, $foundVillaPaths);
        $this->assertEqualsCanonicalizing($expectedStokeDs, $foundStokePaths);

        // 凡例外に 1m x 1.8m ブース矩形が残存しないこと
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
                if ($width >= 5.8 && $width <= 6.6 && $height >= 12.0 && $height <= 13.0 && ($minX > 105 || $minY > 180)) {
                    $residualBoothCount++;
                }
            }
        }
        $this->assertSame(0, $residualBoothCount, '261228版白地図SVG内に旧ブース矩形枠線が残存してはならない');

        $labelEntries = [];
        foreach ($dom->getElementsByTagName('text') as $textEl) {
            $labelEntries[] = [
                'text' => trim((string) $textEl->textContent),
                'x' => round((float) $textEl->getAttribute('x'), 2),
                'y' => round((float) $textEl->getAttribute('y'), 2),
            ];
        }
        $this->assertCount(102, $labelEntries);

        $labels = array_column($labelEntries, 'text');
        $this->assertNotContains('北川邸', $labels);
        $this->assertNotContains('北川さんの家', $labels);
        $this->assertNotContains('スロープ', $labels);

        $expectedLabels = [
            'まるお酒場' => [378.06, 385.40],
            'WANDA' => [378.06, 407.98],
            'ECLAT' => [378.06, 430.56],
            '西村アパート' => [432.50, 407.98],
            '花みつ' => [275.34, 476.44],
            'いとのいろ' => [258.74, 505.48],
            'POLA' => [279.00, 534.52],
            'ｸﾘｰﾆﾝｸﾞ杉田屋' => [245.28, 563.56],
            'ライオンズマンション' => [148.00, 487.48],
            '北川製粉所' => [228.00, 773.60],
            '長島駐車場（旧北川駐車場）内' => [82.00, 964.00],
            'ロックサービス' => [242.00, 987.00],
            '駐車場出入口' => [255.00, 1027.00],
            '駐車場出入り口' => [378.06, 998.60],
            '駐輪場扉' => [378.06, 1024.60],
            '変電設備' => [378.06, 1041.60],
            'Aki食品館（閉店？）' => [598.00, 463.80],
            'HSTⅡ2106' => [798.00, 616.80],
            'ゴミ置き場' => [748.50, 636.10],
            '至内藤邸' => [748.50, 648.00],
            'ヴィラソレイユ' => [511.00, 879.35],
            'みのり' => [646.00, 872.20],
            '川むら' => [646.00, 898.80],
            'もんじゃ衛門' => [621.00, 924.40],
            '（2階）コミュニティ' => [582.00, 942.50],
            'ストーク' => [799.50, 914.00],
            'マンション' => [799.50, 922.50],
            '地下駐車場' => [748.50, 839.50],
            '入り口' => [748.50, 848.00],
            '三和' => [748.50, 877.50],
            'インテリア' => [748.50, 886.00],
            'クリーニング' => [748.50, 912.00],
            'ネオ２１' => [748.50, 920.50],
            'キクバル' => [748.50, 969.60],
            'はらぺこ' => [748.50, 994.00],
            'らいおん' => [748.50, 1002.50],
        ];
        $entranceMatches = array_values(array_map(
            static fn (array $entry): array => [$entry['x'], $entry['y']],
            array_filter(
                $labelEntries,
                static fn (array $entry): bool => $entry['text'] === 'エントランス'
            )
        ));
        $this->assertEqualsCanonicalizing([
            [255.00, 1057.00],
            [748.50, 944.30],
        ], $entranceMatches, 'エントランスラベルがナイスアーバン・ストークマンションの2件存在すること');
        $parkingSpaceMatches = array_values(array_map(
            static fn (array $entry): array => [$entry['x'], $entry['y']],
            array_filter(
                $labelEntries,
                static fn (array $entry): bool => $entry['text'] === '駐車スペース'
            )
        ));
        $this->assertEqualsCanonicalizing([
            [378.06, 968.20],
            [748.50, 603.50],
        ], $parkingSpaceMatches, '駐車スペースラベルが保土ヶ谷パークホームズ・HSTⅡ2106の2件存在すること');
        $niceUrbanMatches = array_values(array_map(
            static fn (array $entry): array => [$entry['x'], $entry['y']],
            array_filter(
                $labelEntries,
                static fn (array $entry): bool => $entry['text'] === 'ナイスアーバン'
            )
        ));
        $this->assertEqualsCanonicalizing([
            [166.00, 1014.50],
            [582.00, 165.00],
        ], $niceUrbanMatches, 'ナイスアーバンラベルが左列・右列続きの2件存在すること');
        $parkHomesMatches = array_values(array_map(
            static fn (array $entry): array => [$entry['x'], $entry['y']],
            array_filter(
                $labelEntries,
                static fn (array $entry): bool => $entry['text'] === '保土ヶ谷パークホームズ'
            )
        ));
        $this->assertEqualsCanonicalizing([
            [443.50, 1003.40],
            [746.00, 169.50],
        ], $parkHomesMatches, '保土ヶ谷パークホームズラベルが左列・右列続きの2件存在すること');
        foreach ($expectedLabels as $labelText => [$expectedX, $expectedY]) {
            $labelMatches = array_values(array_filter(
                $labelEntries,
                static fn (array $entry): bool => $entry['text'] === $labelText
            ));
            $this->assertCount(1, $labelMatches, "{$labelText} のラベルが1件存在すること");
            $this->assertSame($expectedX, $labelMatches[0]['x']);
            $this->assertSame($expectedY, $labelMatches[0]['y']);
        }

        $sanitized = app(SvgBaseMapSanitizer::class)->sanitizeAndExtract($svgContent);
        $this->assertSame('0 0 842 1191', $sanitized['viewbox']);

        $renderer = app(BaseMapVectorRenderer::class);
        $map261228 = SiteBaseMap::create([
            'name' => '商店街平面図 261228版 A3 1/400',
            'cad_version' => '261228',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.80,
            'height_meters' => 168.00,
            'svg_path' => 'maps/shopping_street_base_map_261228.svg',
            'pdf_path' => 'maps/shopping_street_base_map_261228.pdf',
            'viewbox' => '0 0 842 1191',
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->assertTrue($renderer->hasWaterSupplyLegend($map261228));

        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $map261228->id,
            'title' => '商店街261228版ブース・設備配置図',
        ]);
        $area = Area::factory()->create();
        $waterMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $area->id,
            'name' => '手洗い設備1',
            'category' => BoothFacilityCategory::WaterSupply->value,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $waterMaster->id,
            'shape' => SiteMapShape::WaterSupply->value,
            'pos_x' => 300.0,
            'pos_y' => 400.0,
            'width' => 14.0,
            'height' => 14.0,
        ]);

        $response = $this->actingAs($this->user)->get(route('site-maps.pdf', $siteMap));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $pdfBinary = (string) $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBinary);
        $this->assertGreaterThan(20000, strlen($pdfBinary));
    }
}
