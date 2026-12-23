<?php

namespace Tests\Feature;

use App\Enums\SectionType;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionMasterTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);
    }

    /**
     * 担当班マスター一覧画面が5列構成・専用Viteスクリプト・各モーダルDOMを含めて正常に表示されること
     */
    public function test_index_displays_master_table_without_usage_column_and_with_modal_dom(): void
    {
        $usedMaster = Section::factory()->create([
            'name' => '本部総務班',
            'color' => 'indigo',
            'icon' => '🏛️',
            'description' => '全体統括・本部連絡',
            'is_active' => true,
        ]);
        Section::factory()->inactive()->create([
            'name' => '旧夜間警備班',
            'is_active' => false,
        ]);

        $edition = FestivalEdition::factory()->create(['name' => '2027年本祭']);
        EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $usedMaster->id,
        ]);

        $response = $this->actingAs($this->operator)->get(route('sections.index'));

        $response->assertStatus(200);
        $response->assertSee('担当班マスター');
        $response->assertSee('本部総務班');
        $response->assertSee('旧夜間警備班');
        $response->assertSee('無効');
        $response->assertSee('🔒');
        $response->assertSee('使用中');

        // テーブルヘッダーは5列（バッジ列・利用状況列・KPIカードを表示しない仕様）
        $response->assertSee('<th scope="col" class="px-4 py-2.5 whitespace-nowrap w-20">順</th>', false);
        $response->assertSee('<th scope="col" class="px-4 py-2.5 whitespace-nowrap">班名・役割名</th>', false);
        $response->assertSee('<th scope="col" class="px-4 py-2.5 whitespace-nowrap">稼働区分</th>', false);
        $response->assertSee('<th scope="col" class="px-4 py-2.5">標準役割概要</th>', false);
        $response->assertSee('<th scope="col" class="px-4 py-2.5 whitespace-nowrap text-right">操作</th>', false);
        $response->assertDontSee('バッジ</th>', false);
        $response->assertDontSee('利用状況</th>', false);
        $response->assertDontSee('全登録マスター');
        $response->assertDontSee('全稼働区分合計');

        // 班名先頭アイコンと稼働区分のテキスト表示（テーブルセル内のバッジ装飾なし）を検証
        $response->assertSee('<span class="shrink-0" aria-hidden="true">🏛️</span>', false);
        $response->assertSee('<td class="px-4 py-2.5 whitespace-nowrap text-slate-700 font-medium">', false);
        $response->assertDontSee(
            '<span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md text-[11px] font-bold border '.$usedMaster->presenter()->sectionTypeBadgeClasses().'">',
            false
        );

        // フィルターDOM検証
        $response->assertSee('data-filter-section-type="all"', false);
        $response->assertSee('data-filter-section-type="full_day"', false);
        $response->assertSee('data-filter-section-type="time_slot"', false);

        // モーダルDOMとViteスクリプト検証
        $response->assertSee('id="modal-section-detail"', false);
        $response->assertSee('id="modal-section-form"', false);
        $response->assertSee('id="modal-section-delete"', false);
        $response->assertSee('id="btn-open-create-section"', false);
        $response->assertSee('sections-', false);

        // 厳格CSPチェック
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $content = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $content);
    }

    /**
     * 担当班マスターを新規登録でき、同名登録はバリデーションエラーになること
     */
    public function test_store_creates_master_and_rejects_duplicate_name(): void
    {
        $response = $this->actingAs($this->operator)->postJson(route('sections.store'), [
            'name' => '来場者案内班',
            'color' => 'emerald',
            'icon' => '🪧',
            'description' => '主要交差点でのパンフレット配布と道案内',
            'is_active' => true,
        ]);

        $response->assertStatus(200)->assertJsonPath('success', true);
        $this->assertDatabaseHas('sections', [
            'name' => '来場者案内班',
            'color' => 'emerald',
            'icon' => '🪧',
            'is_active' => true,
        ]);

        // 同名の二重登録は失敗すること
        $duplicate = $this->actingAs($this->operator)->postJson(route('sections.store'), [
            'name' => '来場者案内班',
            'color' => 'amber',
        ]);
        $duplicate->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    /**
     * 担当班マスターの更新内容が、それを参照する全開催回次体制へ自動反映されること
     */
    public function test_update_master_propagates_to_referencing_edition_sections(): void
    {
        $master = Section::factory()->create([
            'name' => '仮設衛生班',
            'color' => 'slate',
            'icon' => '🚻',
        ]);
        $editionA = FestivalEdition::factory()->create(['name' => '2026年']);
        $editionB = FestivalEdition::factory()->create(['name' => '2027年']);

        $elA = EditionSection::factory()->create(['festival_edition_id' => $editionA->id, 'section_id' => $master->id]);
        $elB = EditionSection::factory()->create(['festival_edition_id' => $editionB->id, 'section_id' => $master->id]);

        $response = $this->actingAs($this->operator)->putJson(route('sections.update', $master), [
            'name' => '衛生・トイレ管理班',
            'color' => 'teal',
            'icon' => '🧼',
            'description' => '巡回補充および清掃',
            'is_active' => true,
        ]);

        $response->assertStatus(200)->assertJsonPath('success', true);

        $elA->refresh();
        $elB->refresh();
        $this->assertSame('衛生・トイレ管理班', $elA->name);
        $this->assertSame('teal', $elA->color);
        $this->assertSame('🧼', $elA->icon);
        $this->assertSame('衛生・トイレ管理班', $elB->name);
    }

    /**
     * 無効化したマスターは開催回次側の追加候補に表示されず、追加リクエストも拒否されること
     */
    public function test_inactive_master_is_excluded_from_edition_candidates_and_rejected_on_assign(): void
    {
        $activeMaster = Section::factory()->create(['name' => '有効警備班', 'is_active' => true]);
        $inactiveMaster = Section::factory()->inactive()->create(['name' => '廃止予定班']);
        $edition = FestivalEdition::factory()->create();

        $indexResponse = $this->actingAs($this->operator)->get(route('assignments.index', ['festival_edition_id' => $edition->id, 'tab' => 'planning']));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('有効警備班');
        $indexResponse->assertDontSee('廃止予定班');

        $storeSingle = $this->actingAs($this->operator)->postJson(route('assignments.sections.store'), [
            'festival_edition_id' => $edition->id,
            'section_id' => $inactiveMaster->id,
        ]);
        $storeSingle->assertStatus(422)->assertJsonValidationErrors(['section_id']);

        $storeBulk = $this->actingAs($this->operator)->postJson(route('assignments.sections.bulk-store'), [
            'festival_edition_id' => $edition->id,
            'section_ids' => [$activeMaster->id, $inactiveMaster->id],
        ]);
        $storeBulk->assertStatus(422)->assertJsonValidationErrors(['section_ids.1']);
    }

    /**
     * 使用中のマスター削除は422エラーで保護され、未使用マスターのみ削除できること
     */
    public function test_destroy_blocks_used_master_and_deletes_unused_master(): void
    {
        $usedMaster = Section::factory()->create(['name' => '使用中班']);
        $unusedMaster = Section::factory()->create(['name' => '未使用班']);
        $edition = FestivalEdition::factory()->create();
        EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $usedMaster->id,
        ]);

        // 使用中マスター削除は拒否されること
        $blockedResponse = $this->actingAs($this->operator)->deleteJson(route('sections.destroy', $usedMaster));
        $blockedResponse->assertStatus(422)->assertJsonPath('success', false);
        $this->assertDatabaseHas('sections', ['id' => $usedMaster->id]);

        // 未使用マスターは削除できること
        $okResponse = $this->actingAs($this->operator)->deleteJson(route('sections.destroy', $unusedMaster));
        $okResponse->assertStatus(200)->assertJsonPath('success', true);
        $this->assertDatabaseMissing('sections', ['id' => $unusedMaster->id]);
    }

    /**
     * 担当班マスターの表示順を一括並び替えできること
     */
    public function test_reorder_updates_master_display_order(): void
    {
        $sectionA = Section::factory()->create(['display_order' => 10]);
        $sectionB = Section::factory()->create(['display_order' => 20]);

        $response = $this->actingAs($this->operator)->postJson(route('sections.reorder'), [
            'section_ids' => [$sectionB->id, $sectionA->id],
        ]);

        $response->assertStatus(200)->assertJsonPath('success', true);
        $this->assertLessThan($sectionA->fresh()->display_order, $sectionB->fresh()->display_order);
    }

    /**
     * viewerロールは閲覧のみ可能で、登録・編集・削除・並び替えが403になること
     */
    public function test_viewer_can_view_index_but_cannot_mutate_masters(): void
    {
        $section = Section::factory()->create();

        $this->actingAs($this->viewer)->get(route('sections.index'))->assertStatus(200);
        $this->actingAs($this->viewer)->postJson(route('sections.store'), ['name' => 'NG班', 'color' => 'slate'])->assertStatus(403);
        $this->actingAs($this->viewer)->putJson(route('sections.update', $section), ['name' => 'NG変更', 'color' => 'slate'])->assertStatus(403);
        $this->actingAs($this->viewer)->deleteJson(route('sections.destroy', $section))->assertStatus(403);
        $this->actingAs($this->viewer)->postJson(route('sections.reorder'), ['section_ids' => [$section->id]])->assertStatus(403);
    }

    /**
     * マスター上の2階層親子関係ルール（自己参照・非終日親・3階層孫・子班あり削除/区分変更ブロック）を検証
     */
    public function test_master_parent_child_hierarchy_rules_and_guards(): void
    {
        $parentMaster = Section::factory()->fullDay()->create(['name' => '本部親テスト', 'color' => 'slate']);
        $timeSlotMaster = Section::factory()->timeSlot()->create(['name' => '個別時間帯テスト', 'color' => 'red']);

        // 1. 終日親配下に子班を作成できること
        $childRes = $this->actingAs($this->operator)->postJson(route('sections.store'), [
            'name' => 'ステカン子テスト',
            'section_type' => SectionType::TimeSlot->value,
            'parent_section_id' => $parentMaster->id,
            'color' => 'yellow',
            'icon' => '🪧',
        ]);
        $childRes->assertStatus(200)
            ->assertJsonPath('section.parent_section_id', $parentMaster->id)
            ->assertJsonPath('section.section_type', SectionType::TimeSlot->value);

        $childMaster = Section::where('name', 'ステカン子テスト')->firstOrFail();

        // 2. 自己参照は422エラー
        $this->actingAs($this->operator)->putJson(route('sections.update', $parentMaster), [
            'name' => '本部親テスト',
            'section_type' => SectionType::FullDay->value,
            'parent_section_id' => $parentMaster->id,
            'color' => 'slate',
        ])->assertStatus(422)->assertJsonPath('success', false);

        // 3. 個別時間帯担当を親班に指定すると422エラー
        $this->actingAs($this->operator)->postJson(route('sections.store'), [
            'name' => '不正子班1',
            'section_type' => SectionType::TimeSlot->value,
            'parent_section_id' => $timeSlotMaster->id,
            'color' => 'sky',
        ])->assertStatus(422)->assertJsonPath('success', false);

        // 4. 子班を親班に指定（3階層目＝孫）すると422エラー
        $this->actingAs($this->operator)->postJson(route('sections.store'), [
            'name' => '不正孫班',
            'section_type' => SectionType::TimeSlot->value,
            'parent_section_id' => $childMaster->id,
            'color' => 'sky',
        ])->assertStatus(422)->assertJsonPath('success', false);

        // 5. 子班を持つ親班は full_day -> time_slot へ変更不可、削除も不可、自身の親指定も不可
        $this->actingAs($this->operator)->putJson(route('sections.update', $parentMaster), [
            'name' => '本部親テスト',
            'section_type' => SectionType::TimeSlot->value,
            'color' => 'slate',
        ])->assertStatus(422)->assertJsonPath('success', false);
        $this->assertSame(SectionType::FullDay->value, $parentMaster->fresh()->section_type);

        $this->actingAs($this->operator)->deleteJson(route('sections.destroy', $parentMaster))
            ->assertStatus(422)->assertJsonPath('success', false);
        $this->assertDatabaseHas('sections', ['id' => $parentMaster->id]);

        // 一覧画面で2階層ツリーと使用中保護バッジが描画されること
        $indexRes = $this->actingAs($this->operator)->get(route('sections.index'));
        $indexRes->assertOk()->assertSee('使用中')->assertSee('└');

        // 6. 子班を解除（削除）すれば time_slot へ変更可能
        $this->actingAs($this->operator)->deleteJson(route('sections.destroy', $childMaster))
            ->assertStatus(200)->assertJsonPath('success', true);

        $this->actingAs($this->operator)->putJson(route('sections.update', $parentMaster), [
            'name' => '本部親テスト',
            'section_type' => SectionType::TimeSlot->value,
            'color' => 'slate',
        ])->assertStatus(200)->assertJsonPath('section.section_type', SectionType::TimeSlot->value);
    }
}
