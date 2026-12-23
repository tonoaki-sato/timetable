<?php

namespace Tests\Feature;

use App\Enums\SectionStaffRole;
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
            ]);
        }
    }

    public function test_admin_can_view_unified_planning_tab(): void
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
        $firstSection->staffAssignments()->create([
            'staff_id' => $lead->id,
            'role' => SectionStaffRole::Leader->value,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('assignments.index', ['festival_edition_id' => $this->edition->id, 'tab' => 'planning']));

        $response->assertStatus(200);
        $response->assertSee($this->edition->name.' 人員配置');
        $response->assertSee(route('sections.index'));
        $response->assertSee(route('assignments.sections-pdf', ['festival_edition_id' => $this->edition->id]));
        $response->assertSee('本部');
        $response->assertSee('カラーコーン');
        $response->assertSee('└');
        $response->assertSee('佐藤 友秋');
        $response->assertSee('id="assignments-workspace"', false);
        $response->assertSee('id="modal-section-add"', false);
        $response->assertSee('id="modal-section-edit"', false);
        $response->assertSee('id="modal-section-delete"', false);
        $response->assertSee('id="btn-open-section-add"', false);

        $html = (string) $response->getContent();
        $this->assertTrue(
            str_contains($html, 'assignments.js') || str_contains($html, 'assignments-'),
            'assignments script asset should be loaded'
        );
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
    }

    public function test_store_and_bulk_store_edition_sections_and_reject_duplicate(): void
    {
        $master1 = Section::factory()->create(['name' => '音響・PA班']);
        $master2 = Section::factory()->create(['name' => '救護待機班']);
        $master3 = Section::factory()->create(['name' => '広報記録班']);
        $lead1 = Staff::factory()->create(['name' => '班長リーダー1', 'is_active' => true]);
        $lead2 = Staff::factory()->create(['name' => '班長リーダー2', 'is_active' => true]);
        $member = Staff::factory()->create(['name' => 'メンバーA', 'is_active' => true]);

        $response = $this->actingAs($this->adminUser)
            ->post(route('assignments.sections.store'), [
                'festival_edition_id' => $this->edition->id,
                'section_id' => $master1->id,
                'meeting_point' => 'ステージ裏',
                'leader_staff_ids' => [$lead1->id, $lead2->id],
                'member_staff_ids' => [$lead1->id, $member->id],
                'notes' => '朝7時にステージ裏集合',
            ]);

        $response->assertRedirect(route('assignments.index', [
            'festival_edition_id' => $this->edition->id,
            'tab' => 'planning',
        ]));

        $editionSection = EditionSection::where('festival_edition_id', $this->edition->id)
            ->where('section_id', $master1->id)
            ->firstOrFail();

        $this->assertSame('ステージ裏', $editionSection->meeting_point);
        $this->assertSame('朝7時にステージ裏集合', $editionSection->notes);
        // 複数班長を許容し、重複指定時は leader ロールを優先する
        $this->assertDatabaseHas('edition_section_staff', [
            'edition_section_id' => $editionSection->id,
            'staff_id' => $lead1->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        $this->assertDatabaseHas('edition_section_staff', [
            'edition_section_id' => $editionSection->id,
            'staff_id' => $lead2->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        $this->assertDatabaseHas('edition_section_staff', [
            'edition_section_id' => $editionSection->id,
            'staff_id' => $member->id,
            'role' => SectionStaffRole::Member->value,
            'is_day_of' => false,
            'is_fixed' => false,
        ]);
        $this->assertSame(3, $editionSection->staffAssignments()->count());

        // 一括追加
        $bulkRes = $this->actingAs($this->adminUser)
            ->postJson(route('assignments.sections.bulk-store'), [
                'festival_edition_id' => $this->edition->id,
                'section_ids' => [$master2->id, $master3->id],
            ]);
        $bulkRes->assertOk()->assertJsonPath('added_count', 2);

        // 重複追加は422エラー
        $dupRes = $this->actingAs($this->adminUser)
            ->postJson(route('assignments.sections.store'), [
                'festival_edition_id' => $this->edition->id,
                'section_id' => $master1->id,
            ]);
        $dupRes->assertStatus(422)->assertJsonValidationErrors(['section_id']);
    }

    public function test_copy_from_previous_edition_with_and_without_staff(): void
    {
        $source = FestivalEdition::factory()->create(['name' => '2026年本祭', 'year' => 2026]);
        $master = Section::factory()->create(['name' => '衛生コピー班']);
        $lead = Staff::factory()->create(['name' => '引き継ぎ班長', 'is_active' => true]);
        $fixed = Staff::factory()->create(['name' => '引き継ぎ固定員', 'is_active' => true]);
        $dayOfStaff = Staff::factory()->create(['name' => '当日飛び込み員', 'is_active' => true]);

        $sourceEl = EditionSection::factory()->create([
            'festival_edition_id' => $source->id,
            'section_id' => $master->id,
            'meeting_point' => '北側詰所',
            'notes' => '昨年引き継ぎメモ',
        ]);
        $sourceEl->staffAssignments()->create([
            'staff_id' => $lead->id,
            'role' => SectionStaffRole::Leader->value,
            'is_day_of' => false,
            'is_fixed' => false,
            'target_date' => null,
        ]);
        $sourceEl->staffAssignments()->create([
            'staff_id' => $fixed->id,
            'role' => SectionStaffRole::Member->value,
            'is_day_of' => false,
            'is_fixed' => true,
            'target_date' => null,
        ]);
        $sourceEl->staffAssignments()->create([
            'staff_id' => $dayOfStaff->id,
            'role' => SectionStaffRole::Member->value,
            'is_day_of' => true,
            'is_fixed' => false,
            'target_date' => '2026-10-11',
        ]);

        // スタッフ引き継ぎあり（planned 共通のみコピーされ、day_of は除外されること）
        $resWithStaff = $this->actingAs($this->adminUser)->postJson(route('assignments.sections.copy-from'), [
            'source_edition_id' => $source->id,
            'target_edition_id' => $this->edition->id,
            'copy_staff' => true,
        ]);
        $resWithStaff->assertOk()->assertJsonPath('copied_count', 1)->assertJsonPath('skipped_count', 0);

        $copied = EditionSection::where('festival_edition_id', $this->edition->id)
            ->where('section_id', $master->id)
            ->firstOrFail();
        $this->assertSame('北側詰所', $copied->meeting_point);
        $this->assertSame('昨年引き継ぎメモ', $copied->notes);
        $this->assertTrue($copied->isLedBy($lead->id));
        $this->assertEqualsCanonicalizing([$lead->id, $fixed->id], $copied->staffAssignments()->pluck('staff_id')->all());
        $this->assertTrue((bool) $copied->staffAssignments()->where('staff_id', $fixed->id)->first()->is_fixed);

        // スタッフ引き継ぎなし
        $thirdEdition = FestivalEdition::factory()->create(['name' => '2028年本祭', 'year' => 2028]);
        $resWithoutStaff = $this->actingAs($this->adminUser)->postJson(route('assignments.sections.copy-from'), [
            'source_edition_id' => $source->id,
            'target_edition_id' => $thirdEdition->id,
            'copy_staff' => false,
        ]);
        $resWithoutStaff->assertOk()->assertJsonPath('copied_count', 1);

        $copiedNoStaff = EditionSection::where('festival_edition_id', $thirdEdition->id)
            ->where('section_id', $master->id)
            ->firstOrFail();
        $this->assertFalse($copiedNoStaff->hasLead());
        $this->assertCount(0, $copiedNoStaff->staffAssignments);

        // 同一回次コピーはエラー
        $this->actingAs($this->adminUser)->postJson(route('assignments.sections.copy-from'), [
            'source_edition_id' => $source->id,
            'target_edition_id' => $source->id,
            'copy_staff' => true,
        ])->assertStatus(422);
    }

    public function test_update_and_destroy_edition_section(): void
    {
        $this->createSampleSections($this->edition);
        $editionSection = $this->edition->editionSections()
            ->whereHas('section', fn ($q) => $q->where('name', '衛生'))
            ->firstOrFail();
        $group = TaskGroup::factory()->create(['section_id' => $editionSection->section_id]);
        $task = Task::factory()->create(['task_group_id' => $group->id]);

        $staff = Staff::factory()->create(['name' => '山田 太郎', 'is_active' => true]);

        $this->actingAs($this->operatorUser)
            ->put(route('assignments.sections.update', $editionSection), [
                'meeting_point' => '衛生テント',
                'leader_staff_ids' => [$staff->id],
                'sync_assignments' => 1,
                'notes' => '衛生更新メモ',
            ])
            ->assertRedirect(route('assignments.index', [
                'festival_edition_id' => $this->edition->id,
                'tab' => 'planning',
            ]));

        $editionSection->refresh();
        $this->assertSame('衛生テント', $editionSection->meeting_point);
        $this->assertTrue($editionSection->isLedBy($staff->id));
        $this->assertTrue($staff->ledEditionSections->contains($editionSection));

        // 解除してもタスク・タスクグループ・マスターは残る
        $masterSectionId = $editionSection->section_id;
        $this->actingAs($this->adminUser)
            ->delete(route('assignments.sections.destroy', $editionSection))
            ->assertRedirect(route('assignments.index', [
                'festival_edition_id' => $this->edition->id,
                'tab' => 'planning',
            ]));

        $this->assertDatabaseMissing('edition_sections', ['id' => $editionSection->id]);
        $this->assertDatabaseHas('sections', ['id' => $masterSectionId]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }

    public function test_permissions_and_legacy_routes_removed(): void
    {
        $this->assertFalse(Route::has('edition-sections.index'));
        $this->assertFalse(Route::has('edition-sections.store'));
        $this->assertFalse(Route::has('assignments.task-group-staff.store'));
        $this->assertFalse(Route::has('timetable-sections.index'));
        $this->assertFalse(Route::has('timetables.sections.index'));

        $this->createSampleSections($this->edition);
        $editionSection = $this->edition->editionSections()->firstOrFail();

        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->actingAs($viewer)
            ->get(route('assignments.index', ['festival_edition_id' => $this->edition->id]))
            ->assertOk()
            ->assertDontSee('id="btn-open-section-add"', false)
            ->assertDontSee('js-btn-edit-section', false)
            ->assertDontSee('js-btn-delete-section', false);

        $this->actingAs($viewer)
            ->postJson(route('assignments.sections.store'), [
                'festival_edition_id' => $this->edition->id,
                'section_id' => Section::factory()->create()->id,
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->deleteJson(route('assignments.sections.destroy', $editionSection))
            ->assertForbidden();

        $inactive = User::factory()->create(['role' => 'admin', 'is_active' => false]);
        $this->actingAs($inactive)
            ->get(route('assignments.index', ['festival_edition_id' => $this->edition->id]))
            ->assertForbidden();
    }
}
