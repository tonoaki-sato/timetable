<?php

namespace Tests\Feature;

use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EditionSectionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $operatorUser;

    protected FestivalEdition $edition;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->operatorUser = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->edition = FestivalEdition::factory()->create([
            'name' => '第10回テスト本祭',
            'year' => 2027,
        ]);
    }

    /**
     * テスト用のサンプル担当班マスター＋回次体制を一括生成するヘルパー
     */
    private function createSampleSections(FestivalEdition $edition): void
    {
        $hq = Section::firstOrCreate(
            ['name' => '本部'],
            [
                'icon' => '🏛️',
                'color' => 'slate',
                'section_type' => 'full_day',
                'is_headquarters' => true,
                'description' => '全体統括・本部連絡',
                'display_order' => 10,
                'is_active' => true,
            ]
        );
        EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $hq->id,
        ]);

        $sampleSections = [
            ['name' => 'カラーコーン', 'icon' => '🔺', 'color' => 'amber', 'description' => '路上規制バー・コーン搬入・本設置・撤去', 'display_order' => 20, 'parent_section_id' => $hq->id],
            ['name' => '給水設備', 'icon' => '🚰', 'color' => 'sky', 'description' => '給水タンク・仮設手洗い場・配管ホース設置', 'display_order' => 30, 'parent_section_id' => $hq->id],
            ['name' => '衛生', 'icon' => '🚻', 'color' => 'emerald', 'description' => '仮設トイレ・ごみステーション設置・回収袋交換', 'display_order' => 40, 'parent_section_id' => null],
            ['name' => '巡回', 'icon' => '🚨', 'color' => 'purple', 'description' => '会場警備・迷子対応・防犯パトロール・動線監視', 'display_order' => 50, 'parent_section_id' => null],
        ];

        foreach ($sampleSections as $sectionData) {
            $master = Section::firstOrCreate(
                ['name' => $sectionData['name']],
                [
                    'icon' => $sectionData['icon'],
                    'color' => $sectionData['color'],
                    'description' => $sectionData['description'],
                    'display_order' => $sectionData['display_order'],
                    'parent_section_id' => $sectionData['parent_section_id'],
                    'is_active' => true,
                ]
            );

            EditionSection::factory()->create([
                'festival_edition_id' => $edition->id,
                'section_id' => $master->id,
                'lead_staff_id' => null,
            ]);
        }
    }

    /**
     * 1. 開催回次別担当班体制一覧画面の表示・モーダルDOM・Viteスクリプト・Strict CSP検証
     */
    public function test_admin_and_operator_can_view_edition_sections_index(): void
    {
        $this->createSampleSections($this->edition);

        $lead = Staff::factory()->create([
            'name' => '佐藤 友秋',
            'affiliation' => '青年部',
            'is_active' => true,
        ]);
        $firstSection = $this->edition->editionSections()
            ->whereHas('section', fn ($q) => $q->where('name', 'カラーコーン'))
            ->firstOrFail();
        $firstSection->update(['lead_staff_id' => $lead->id]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('edition-sections.index', ['festival_edition_id' => $this->edition->id]));

        $response->assertStatus(200);
        $response->assertSee($this->edition->name.' の担当班体制');
        $response->assertSee(route('sections.index'));
        $response->assertSee(route('assignments.index', ['festival_edition_id' => $this->edition->id]));
        $response->assertSee(route('edition-sections.print', ['festival_edition_id' => $this->edition->id]));
        $response->assertSee('本部');
        $response->assertSee('カラーコーン');
        $response->assertSee('└');
        $response->assertSee('佐藤 友秋');
        $response->assertSee('id="edition-sections-app"', false);
        $response->assertSee('id="modal-esection-detail"', false);
        $response->assertSee('id="modal-esection-add"', false);
        $response->assertSee('id="modal-esection-edit"', false);
        $response->assertSee('id="modal-esection-delete"', false);
        $response->assertSee('id="btn-open-esection-add"', false);
        $response->assertSee('edition-sections', false);

        $html = (string) $response->getContent();
        $this->assertTrue(
            str_contains($html, 'edition-sections.js') || str_contains($html, 'edition-sections-'),
            'edition-sections script asset should be loaded'
        );
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
    }

    /**
     * 2. 単一追加（班長未設定可・班長＆固定スタッフ同時指定可）と重複追加の拒否
     */
    public function test_store_and_bulk_store_edition_sections_and_reject_duplicate(): void
    {
        $master1 = Section::factory()->create(['name' => '音響・PA班']);
        $master2 = Section::factory()->create(['name' => '救護待機班']);
        $master3 = Section::factory()->create(['name' => '広報記録班']);
        $lead = Staff::factory()->create(['name' => '班長リーダー', 'is_active' => true]);
        $fixed = Staff::factory()->create(['name' => '固定スタッフA', 'is_active' => true]);

        $response = $this->actingAs($this->adminUser)
            ->post(route('edition-sections.store'), [
                'festival_edition_id' => $this->edition->id,
                'section_id' => $master1->id,
                'lead_staff_id' => $lead->id,
                'member_staff_ids' => [$fixed->id],
                'notes' => '朝7時にステージ裏集合',
            ]);

        $response->assertRedirect(route('edition-sections.index', ['festival_edition_id' => $this->edition->id]));
        $editionSection = EditionSection::where('festival_edition_id', $this->edition->id)
            ->where('section_id', $master1->id)
            ->firstOrFail();
        $this->assertSame($lead->id, (int) $editionSection->lead_staff_id);
        $this->assertSame('朝7時にステージ裏集合', $editionSection->notes);
        $this->assertDatabaseHas('edition_section_staff', [
            'edition_section_id' => $editionSection->id,
            'staff_id' => $fixed->id,
            'assignment_phase' => 'planned',
            'mobility_type' => 'flexible',
        ]);
        // 班長はメンバー表へ二重登録されない
        $this->assertDatabaseMissing('edition_section_staff', [
            'edition_section_id' => $editionSection->id,
            'staff_id' => $lead->id,
        ]);

        // 一括追加
        $bulkRes = $this->actingAs($this->adminUser)
            ->postJson(route('edition-sections.bulk-store'), [
                'festival_edition_id' => $this->edition->id,
                'section_ids' => [$master2->id, $master3->id],
            ]);
        $bulkRes->assertOk()->assertJsonPath('added_count', 2);

        // 重複追加は422エラー
        $dupRes = $this->actingAs($this->adminUser)
            ->postJson(route('edition-sections.store'), [
                'festival_edition_id' => $this->edition->id,
                'section_id' => $master1->id,
            ]);
        $dupRes->assertStatus(422)->assertJsonValidationErrors(['section_id']);
    }

    /**
     * 3. 過去の開催回次からのコピー（スタッフ引き継ぎあり／なし）と同一回次コピーの拒否
     */
    public function test_copy_from_previous_edition_with_and_without_staff(): void
    {
        $source = FestivalEdition::factory()->create(['name' => '2026年本祭', 'year' => 2026]);
        $master = Section::factory()->create(['name' => '衛生コピー班']);
        $lead = Staff::factory()->create(['name' => '引き継ぎ班長', 'is_active' => true]);
        $fixed = Staff::factory()->create(['name' => '引き継ぎ固定員', 'is_active' => true]);

        $sourceEl = EditionSection::factory()->create([
            'festival_edition_id' => $source->id,
            'section_id' => $master->id,
            'lead_staff_id' => $lead->id,
            'notes' => '昨年引き継ぎメモ',
        ]);
        $sourceEl->staffAssignments()->create([
            'staff_id' => $fixed->id,
            'assignment_phase' => 'planned',
            'mobility_type' => 'fixed',
            'target_date' => null,
        ]);
        $dayOfStaff = Staff::factory()->create(['name' => '当日飛び込み員', 'is_active' => true]);
        $sourceEl->staffAssignments()->create([
            'staff_id' => $dayOfStaff->id,
            'assignment_phase' => 'day_of',
            'mobility_type' => 'flexible',
            'target_date' => '2026-10-11',
        ]);

        // スタッフ引き継ぎあり（planned 共通のみコピーされ、day_of は除外されること）
        $resWithStaff = $this->actingAs($this->adminUser)->postJson(route('edition-sections.copy-from'), [
            'source_edition_id' => $source->id,
            'target_edition_id' => $this->edition->id,
            'copy_staff' => true,
        ]);
        $resWithStaff->assertOk()->assertJsonPath('copied_count', 1)->assertJsonPath('skipped_count', 0);

        $copied = EditionSection::where('festival_edition_id', $this->edition->id)
            ->where('section_id', $master->id)
            ->firstOrFail();
        $this->assertSame($lead->id, $copied->lead_staff_id);
        $this->assertSame('昨年引き継ぎメモ', $copied->notes);
        $this->assertEqualsCanonicalizing([$fixed->id], $copied->staffAssignments()->pluck('staff_id')->all());
        $this->assertSame('fixed', $copied->staffAssignments()->first()->mobility_type);

        // スタッフ引き継ぎなし
        $thirdEdition = FestivalEdition::factory()->create(['name' => '2028年本祭', 'year' => 2028]);
        $resWithoutStaff = $this->actingAs($this->adminUser)->postJson(route('edition-sections.copy-from'), [
            'source_edition_id' => $source->id,
            'target_edition_id' => $thirdEdition->id,
            'copy_staff' => false,
        ]);
        $resWithoutStaff->assertOk()->assertJsonPath('copied_count', 1);

        $copiedNoStaff = EditionSection::where('festival_edition_id', $thirdEdition->id)
            ->where('section_id', $master->id)
            ->firstOrFail();
        $this->assertNull($copiedNoStaff->lead_staff_id);
        $this->assertCount(0, $copiedNoStaff->staffAssignments);

        // 同一回次コピーはエラー
        $this->actingAs($this->adminUser)->postJson(route('edition-sections.copy-from'), [
            'source_edition_id' => $source->id,
            'target_edition_id' => $source->id,
            'copy_staff' => true,
        ])->assertStatus(422);
    }

    /**
     * 4. 更新（班長の設定・解除）と削除（タスクやマスターに影響しないこと）
     */
    public function test_update_and_destroy_edition_section(): void
    {
        $this->createSampleSections($this->edition);
        $editionSection = $this->edition->editionSections()
            ->whereHas('section', fn ($q) => $q->where('name', '衛生'))
            ->firstOrFail();
        $group = TaskGroup::factory()->create(['section_id' => $editionSection->section_id]);
        $task = Task::factory()->create(['task_group_id' => $group->id]);

        $staff = Staff::factory()->create(['name' => '山田 太郎', 'is_active' => true]);

        // 班長割り当て
        $this->actingAs($this->operatorUser)
            ->put(route('edition-sections.update', $editionSection), [
                'lead_staff_id' => $staff->id,
                'notes' => '衛生更新メモ',
            ])
            ->assertRedirect(route('edition-sections.index', ['festival_edition_id' => $this->edition->id]));

        $editionSection->refresh();
        $this->assertSame($staff->id, $editionSection->lead_staff_id);
        $this->assertDatabaseMissing('edition_section_staff', [
            'edition_section_id' => $editionSection->id,
            'staff_id' => $staff->id,
        ]);
        $this->assertTrue($staff->ledEditionSections->contains($editionSection));

        // 解除してもタスク・タスクグループ・マスターは残る
        $masterSectionId = $editionSection->section_id;
        $this->actingAs($this->adminUser)
            ->delete(route('edition-sections.destroy', $editionSection))
            ->assertRedirect(route('edition-sections.index', ['festival_edition_id' => $this->edition->id]));

        $this->assertDatabaseMissing('edition_sections', ['id' => $editionSection->id]);
        $this->assertDatabaseHas('sections', ['id' => $masterSectionId]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }

    /**
     * 5. 権限チェックと旧ルート完全削除の確認
     */
    public function test_permissions_and_legacy_routes_removed(): void
    {
        $this->assertFalse(Route::has('timetable-sections.index'));
        $this->assertFalse(Route::has('timetables.sections.index'));
        $this->assertFalse(Route::has('timetables.sections.store'));
        $this->assertFalse(Route::has('timetables.sections.reorder'));

        $this->createSampleSections($this->edition);
        $editionSection = $this->edition->editionSections()->firstOrFail();

        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->actingAs($viewer)
            ->get(route('edition-sections.index', ['festival_edition_id' => $this->edition->id]))
            ->assertOk()
            ->assertSee('btn-view-esection', false)
            ->assertDontSee('id="btn-open-esection-add"', false)
            ->assertDontSee('btn-edit-esection', false)
            ->assertDontSee('btn-delete-esection', false);

        $this->actingAs($viewer)
            ->postJson(route('edition-sections.store'), [
                'festival_edition_id' => $this->edition->id,
                'section_id' => Section::factory()->create()->id,
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->deleteJson(route('edition-sections.destroy', $editionSection))
            ->assertForbidden();

        $inactive = User::factory()->create(['role' => 'admin', 'is_active' => false]);
        $this->actingAs($inactive)
            ->get(route('edition-sections.index', ['festival_edition_id' => $this->edition->id]))
            ->assertForbidden();
    }
}
