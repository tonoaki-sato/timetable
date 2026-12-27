<?php

namespace Tests\Feature;

use App\Enums\VisitorMap\VisitorMapLayoutTemplate;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Models\FestivalEdition;
use App\Models\User;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Models\VisitorMapFacility;
use App\Models\VisitorMapSpot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorMapManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
    }

    public function test_index_editor_and_preview_render_cleanly_without_inline_csp_violations_or_browser_print(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026, 'name' => '第34回 テスト回']);
        $map = VisitorMap::factory()->create([
            'festival_edition_id' => $edition->id,
            'title' => '第34回 宿場まつりテストマップ',
            'created_by' => $this->operator->id,
        ]);
        $cat = VisitorMapCategory::factory()->create(['visitor_map_id' => $map->id, 'name' => '屋外調理']);
        VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'pin_number' => 1,
            'name' => 'テスト焼き鳥屋',
            'description' => '炭火やきとり',
        ]);
        VisitorMapFacility::factory()->create(['visitor_map_id' => $map->id, 'label' => '本陣・運営本部']);

        // 一覧画面（ページ内回次セレクト廃止・グローバル選択回次バッジ表示）
        $editionB = FestivalEdition::factory()->create(['year' => 2027, 'name' => '第35回 別回']);
        VisitorMap::factory()->create([
            'festival_edition_id' => $editionB->id,
            'title' => '第35回 別回マップ',
            'created_by' => $this->operator->id,
        ]);

        $indexRes = $this->actingAs($this->viewer)
            ->withSession(['workspace.festival_edition_id' => $edition->id])
            ->get(route('visitor-maps.index'));
        $indexRes->assertOk()
            ->assertSee('来場者向けマップ一覧')
            ->assertSee('🗓️ '.$edition->name)
            ->assertSee('第34回 宿場まつりテストマップ')
            ->assertDontSee('第35回 別回マップ')
            ->assertDontSee('id="filter-festival-edition"', false)
            ->assertSee('name="festival_edition_id" value="'.$edition->id.'"', false)
            ->assertSee('id="modal-visitor-map-form"', false)
            ->assertSee('印刷・デザイン設定')
            ->assertDontSee('スポット・設備')
            ->assertSee('visitor-maps', false);

        // 別回次へセッション切替すると追従すること
        $this->actingAs($this->viewer)
            ->withSession(['workspace.festival_edition_id' => $editionB->id])
            ->get(route('visitor-maps.index'))
            ->assertOk()
            ->assertSee('第35回 別回マップ')
            ->assertDontSee('第34回 宿場まつりテストマップ');

        // エディタ画面（2カラム＋SVG直下インスペクタ＋吸着・整列ボタン）
        $editorRes = $this->actingAs($this->operator)->get(route('visitor-maps.editor', $map));
        $editorRes->assertOk()
            ->assertSee('visitor-map-editor-root', false)
            ->assertSee('editor-inspector-panel', false)
            ->assertSee('insp-spot-pin-dot', false)
            ->assertSee('insp-fac-badge-dot', false)
            ->assertSee('insp-card-preview-spec', false)
            ->assertSee('insp-card-preview-badges', false)
            ->assertSee('insp-has-free-toilet', false)
            ->assertSee('insp-has-paid-toilet', false)
            ->assertSee('insp-has-nursing-room', false)
            ->assertSee('無料トイレ')
            ->assertSee('100円トイレ')
            ->assertSee('授乳室')
            ->assertDontSee('仮設トイレ（無料）')
            ->assertDontSee('公衆トイレ（有料）')
            ->assertDontSee('授乳室テント')
            ->assertSee('whitespace-nowrap', false)
            ->assertSee('has-[:checked]:border-indigo-400', false)
            ->assertSee('layer-guides', false)
            ->assertSee('btn-toggle-snap', false)
            ->assertSee('btn-auto-align', false)
            ->assertSee('btn-renumber-spots', false)
            ->assertSee('spots\/renumber', false)
            ->assertSee('spots\/restore-numbers', false)
            ->assertDontSee('spots\/reorder', false)
            ->assertSee('modal-sync-diff', false)
            ->assertSee('modal-base-map', false)
            ->assertSee('visitor-map-editor', false);

        // 仕上がりプレビュー画面（ブラウザ印刷ボタン・window.print 不在＋絶対配置ステージDOMを検証）
        $previewRes = $this->actingAs($this->viewer)->get(route('visitor-maps.preview', $map));
        $previewRes->assertOk()
            ->assertSee('仕上がりプレビュー')
            ->assertSee('id="preview-sheet-frame"', false)
            ->assertSee('id="preview-sheet-outer-border"', false)
            ->assertSee('id="preview-sheet-inner"', false)
            ->assertSee('id="preview-left-panel"', false)
            ->assertSee('id="preview-map-container"', false)
            ->assertSee('id="preview-map-svg"', false)
            ->assertSee('id="preview-cards-layer"', false)
            ->assertSee('id="preview-footer"', false)
            ->assertSee('id="preview-zoom-fit"', false)
            ->assertSee('id="preview-sheet-meta"', false)
            ->assertSee('visitor-map-preview', false)
            ->assertDontSee('id="preview-cards-grid"', false)
            ->assertDontSee('window.print');

        $this->assertPreviewPayloadHasLandscapeLayout($previewRes->getContent());

        foreach ([$indexRes, $editorRes] as $formRes) {
            $formHtml = $formRes->getContent();
            preg_match_all('/<(?:input|select|textarea)\b[^>]*class="([^"]*border-slate-300[^"]*)"/i', $formHtml, $controlMatches);
            $this->assertNotEmpty($controlMatches[1]);
            foreach ($controlMatches[1] as $classAttr) {
                if (preg_match('/(?:^|\s)file:border-slate-300(?:\s|$)/', $classAttr) === 1) {
                    $this->assertMatchesRegularExpression('/(?:^|\s)file:border(?:\s|$)/', $classAttr);
                }
                if (preg_match('/(?:^|\s)border-slate-300(?:\s|$)/', $classAttr) === 1) {
                    $this->assertMatchesRegularExpression('/(?:^|\s)border(?:\s|$)/', $classAttr);
                }
            }
        }

        foreach ([$indexRes, $editorRes, $previewRes] as $res) {
            $html = $res->getContent();
            $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=\s*["\']/i', $html);
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
            $this->assertDoesNotMatchRegularExpression('/<script\b(?![^>]*\bsrc=)[^>]*>/i', $html);
        }
    }

    public function test_viewer_cannot_create_update_or_delete_visitor_map(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create(['festival_edition_id' => $edition->id]);

        $this->actingAs($this->viewer)
            ->post(route('visitor-maps.store'), [
                'festival_edition_id' => $edition->id,
                'title' => '無権限作成',
            ])
            ->assertForbidden();

        $this->actingAs($this->viewer)
            ->put(route('visitor-maps.update', $map), [
                'title' => '無権限更新',
                'status' => 'draft',
                'layout_template' => 'two_side_split',
                'paper_size' => 'A3',
                'theme_style' => 'shukuba_edo',
            ])
            ->assertForbidden();

        $this->actingAs($this->viewer)
            ->delete(route('visitor-maps.destroy', $map))
            ->assertForbidden();
    }

    public function test_operator_can_create_clone_and_delete_visitor_map(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);

        $createRes = $this->actingAs($this->operator)->post(route('visitor-maps.store'), [
            'festival_edition_id' => $edition->id,
            'title' => '前日確定版マップ',
            'layout_template' => 'two_side_split',
            'paper_size' => 'A3',
            'theme_style' => 'shukuba_edo',
        ]);

        $map = VisitorMap::query()->where('title', '前日確定版マップ')->firstOrFail();
        $createRes->assertRedirect(route('visitor-maps.editor', $map));

        VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'pin_number' => 1,
            'name' => '複製テスト店',
            'toilet_type' => 'paid',
            'has_nursing_room' => true,
        ]);

        $this->actingAs($this->operator)
            ->post(route('visitor-maps.clone', $map))
            ->assertRedirect();

        $cloned = VisitorMap::query()->where('title', '前日確定版マップ（複製）')->first();
        $this->assertNotNull($cloned);
        $this->assertSame(1, $cloned->spots()->count());
        $clonedSpot = $cloned->spots()->firstOrFail();
        $this->assertSame('paid', $clonedSpot->toilet_type?->value);
        $this->assertTrue($clonedSpot->has_nursing_room);

        $this->actingAs($this->operator)
            ->delete(route('visitor-maps.destroy', $cloned))
            ->assertRedirect(route('visitor-maps.index', ['festival_edition_id' => $edition->id]));

        $this->assertDatabaseMissing('visitor_maps', ['id' => $cloned->id]);
    }

    public function test_preview_renders_all_layout_templates_with_landscape_coordinates_and_strict_csp(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create([
            'festival_edition_id' => $edition->id,
            'title' => 'レイアウト別プレビュー検証',
            'created_by' => $this->operator->id,
        ]);
        $cat = VisitorMapCategory::factory()->create(['visitor_map_id' => $map->id, 'name' => '飲食']);
        VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'pin_number' => 1,
            'name' => '検証スポット',
            'description' => 'プレビュー検証用',
            'show_on_map' => true,
            'show_in_card_list' => true,
            'toilet_type' => 'free',
            'has_nursing_room' => true,
            'pin_x' => 200,
            'pin_y' => 120,
            'show_leader_line' => true,
            'label_x' => 200,
            'label_y' => 90,
        ]);
        VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'pin_number' => 2,
            'name' => '有料トイレ協力店',
            'description' => 'プレビュー凡例検証用',
            'show_on_map' => true,
            'show_in_card_list' => true,
            'toilet_type' => 'paid',
            'has_nursing_room' => false,
            'pin_x' => 300,
            'pin_y' => 120,
        ]);
        VisitorMapFacility::factory()->create([
            'visitor_map_id' => $map->id,
            'label' => '本部テント',
            'show_in_legend' => true,
        ]);

        foreach ([
            [VisitorMapLayoutTemplate::TwoSideSplit, VisitorMapPaperSize::A4],
            [VisitorMapLayoutTemplate::Surround6Col, VisitorMapPaperSize::B4],
            [VisitorMapLayoutTemplate::BottomGrid4Col, VisitorMapPaperSize::A3],
        ] as [$template, $paperSize]) {
            $map->update([
                'layout_template' => $template,
                'paper_size' => $paperSize,
            ]);

            $res = $this->actingAs($this->viewer)->get(route('visitor-maps.preview', $map));
            $res->assertOk()
                ->assertSee('id="preview-sheet-frame"', false)
                ->assertSee('id="preview-left-panel"', false)
                ->assertSee('id="preview-map-container"', false)
                ->assertSee('id="preview-map-svg"', false)
                ->assertSee('id="preview-cards-layer"', false)
                ->assertSee('id="preview-footer"', false)
                ->assertSee('id="preview-zoom-fit"', false)
                ->assertSee('id="preview-sheet-meta"', false)
                ->assertSee('visitor-map-preview', false);

            $html = $res->getContent();
            $payload = $this->assertPreviewPayloadHasLandscapeLayout($html);
            $firstPage = $payload['layout']['pages'][0];
            $this->assertSame(['free_toilet', 'paid_toilet', 'nursing_room'], array_column($firstPage['amenity_legend'], 'key'));
            $this->assertSame(['WC', 'WC', '授乳'], array_column($firstPage['amenity_legend'], 'icon_text'));
            $this->assertSame(['WC', '授乳'], array_column($firstPage['cards'][0]['amenity_badges'], 'icon_text'));
            $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=\s*["\']/i', $html);
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
            $this->assertDoesNotMatchRegularExpression('/<script\b(?![^>]*\bsrc=)[^>]*>/i', $html);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function assertPreviewPayloadHasLandscapeLayout(string $html): array
    {
        $this->assertSame(1, preg_match('/data-preview="([^"]+)"/', $html, $matches));
        $payload = json_decode(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
        $this->assertIsArray($payload);

        $layout = $payload['layout'] ?? [];
        $this->assertGreaterThan((float) $layout['page_height_pt'], (float) $layout['page_width_pt']);
        $this->assertNotEmpty($layout['pages'] ?? []);

        $firstPage = $layout['pages'][0];
        foreach (['left_panel_rect', 'map_rect', 'footer_rect'] as $rectKey) {
            $this->assertArrayHasKey($rectKey, $firstPage);
            $this->assertGreaterThan(0, (float) $firstPage[$rectKey]['width']);
            $this->assertGreaterThan(0, (float) $firstPage[$rectKey]['height']);
        }

        $this->assertNotEmpty($firstPage['cards'] ?? []);
        $firstCard = $firstPage['cards'][0];
        foreach (['x', 'y', 'width', 'height'] as $coordKey) {
            $this->assertArrayHasKey($coordKey, $firstCard);
        }
        $this->assertGreaterThan(0, (float) $firstCard['width']);
        $this->assertGreaterThan(0, (float) $firstCard['height']);

        return $payload;
    }
}
