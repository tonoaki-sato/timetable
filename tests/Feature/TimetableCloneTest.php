<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\SectionStaffRole;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Location;
use App\Models\LocationSchedule;
use App\Models\LocationType;
use App\Models\Schedule;
use App\Models\Section;
use App\Models\SectionDispatch;
use App\Models\SectionRequest;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableCloneTest extends TestCase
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
     * 複製元データを一式生成するヘルパー
     *
     * @return array<string, mixed>
     */
    private function createSourceTimetableDataset(): array
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $sourceTimetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '2025年本祭 1日目',
            'target_date' => '2025-10-18',
            'start_time' => '08:00:00',
            'end_time' => '18:00:00',
            'description' => '前年運行の注意事項',
            'road_periods' => [
                ['start_time' => '10:00', 'end_time' => '17:00', 'label' => '歩行者天国', 'status' => 'closed'],
            ],
            'festival_periods' => [
                ['start_time' => '11:00', 'end_time' => '16:30', 'label' => '本祭開催', 'status' => 'active'],
            ],
            'created_by' => $this->operator->id,
        ]);

        $leadStaff = Staff::factory()->create(['name' => '山田 班長', 'is_active' => true]);
        $fixedStaff = Staff::factory()->create(['name' => '佐藤 固定', 'is_active' => true]);

        $hqMaster = Section::factory()->headquarters()->create(['name' => '本部班']);
        EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $hqMaster->id,
        ]);

        $masterSection = Section::factory()->create([
            'name' => 'カラーコーン班',
            'icon' => '🔺',
            'color' => 'amber',
        ]);
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $leadStaff->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $fixedStaff->id,
            'role' => SectionStaffRole::Member->value,
        ]);

        $group = TaskGroup::factory()->create([
            'name' => 'コーン設置グループ',
            'section_id' => $masterSection->id,
        ]);

        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => 'コーン設置',
            'start_at' => '2025-10-18 08:30:00',
            'end_at' => '2025-10-18 09:30:00',
        ]);

        SectionDispatch::create([
            'festival_edition_id' => $edition->id,
            'target_date' => '2025-10-18',
            'source_section_id' => $hqMaster->id,
            'target_section_id' => $masterSection->id,
            'staff_id' => $fixedStaff->id,
            'status' => 'dispatched',
            'dispatched_at' => now(),
        ]);

        $locationType = LocationType::factory()->create();
        $locationA = Location::factory()->create([
            'location_type_id' => $locationType->id,
            'name' => '番所地下倉庫',
            'display_order' => 10,
        ]);
        $locationB = Location::factory()->create([
            'location_type_id' => $locationType->id,
            'name' => 'メイン通り本部',
            'display_order' => 20,
        ]);

        LocationSchedule::create([
            'location_id' => $locationA->id,
            'start_at' => '2025-10-18 07:00:00',
            'end_at' => '2025-10-18 19:00:00',
            'availability_status' => 'available',
        ]);

        $vendor = Vendor::create(['name' => '商店街カフェ']);
        $area = Area::create([
            'location_id' => $locationB->id,
            'name' => 'メイン通りA列',
            'display_order' => 10,
            'is_active' => true,
        ]);
        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => 'カフェブース',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
            'vendor_id' => $vendor->id,
        ]);

        $siteBaseMap = SiteBaseMap::create([
            'name' => '平面図 1/400 A3',
            'cad_version' => '260927',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.8,
            'height_meters' => 168.0,
            'svg_path' => 'maps/shopping_street_base_map_260813.svg',
            'pdf_path' => 'maps/shopping_street_base_map_260813.pdf',
            'viewbox' => '0 0 842 1191',
            'is_default' => true,
            'is_active' => true,
        ]);
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $siteBaseMap->id,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $master->id,
            'shape' => SiteMapShape::BoothWithTent->value,
            'label_override' => 'A-01 カフェ',
            'pos_x' => 120.50,
            'pos_y' => 240.25,
            'width' => 30.00,
            'height' => 20.00,
            'rotation' => 0,
        ]);

        SectionRequest::create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
            'target_date' => '2025-10-18',
            'requested_by_staff_id' => $leadStaff->id,
            'request_type' => 'staffing',
            'requested_count' => 2,
            'status' => 'pending',
            'reason' => '前年応援要請',
        ]);

        return compact('edition', 'siteMap', 'sourceTimetable', 'leadStaff', 'fixedStaff', 'vendor', 'locationA', 'locationB', 'master');
    }

    /**
     * 一覧画面に複製導線と複製モーダルが表示され、copy_sections / copy_section_staff が撤去されていること
     */
    public function test_clone_entry_links_and_preset_create_form_render_cleanly(): void
    {
        $dataset = $this->createSourceTimetableDataset();
        $source = $dataset['sourceTimetable'];

        $indexResponse = $this->actingAs($this->operator)->get(route('timetables.index'));
        $indexResponse->assertOk()
            ->assertSee('btn-clone-timetable')
            ->assertSee('data-source-id="'.$source->id.'"', false)
            ->assertSee('modal-timetable-form')
            ->assertSee('id="modal_source_timetable_id"', false)
            ->assertSee('id="modal_copy_tasks"', false)
            ->assertDontSee('id="modal_copy_sections"', false)
            ->assertDontSee('id="modal_copy_section_staff"', false)
            ->assertDontSee('id="modal_copy_booth_facility_masters"', false)
            ->assertDontSee('btn-reset-to-blank')
            ->assertDontSee('白紙作成に戻す');

        $this->assertTrue(
            str_contains($indexResponse->getContent(), 'timetables.js') || str_contains($indexResponse->getContent(), 'timetables-'),
            'timetables script asset is loaded'
        );

        $showResponse = $this->actingAs($this->operator)->get(route('timetables.show', $source));
        $showResponse->assertOk()
            ->assertDontSee('この運行から新規作成');

        $content = $indexResponse->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $content);
    }

    /**
     * 過去の運行情報をもとにタスクのみを日数シフト複製し、担当班体制・マスター・当日ログは複製されないこと
     */
    public function test_can_clone_timetable_tasks_only_with_date_shift(): void
    {
        $dataset = $this->createSourceTimetableDataset();
        $source = $dataset['sourceTimetable'];

        $response = $this->actingAs($this->operator)->post(route('timetables.store'), [
            'festival_edition_id' => $dataset['edition']->id,
            'source_timetable_id' => $source->id,
            'target_date' => '2027-10-18',
            'name' => '2026年本祭 1日目',
            'start_time' => '08:00',
            'end_time' => '18:00',
            'description' => '2026年版の注意事項',
            'road_periods' => [
                ['start_time' => '10:00', 'end_time' => '17:00', 'label' => '歩行者天国', 'status' => 'closed'],
            ],
            'festival_periods' => [
                ['start_time' => '11:00', 'end_time' => '16:30', 'label' => '本祭開催', 'status' => 'active'],
            ],
            'copy_tasks' => '1',
        ]);

        $newTimetable = Timetable::where('target_date', '2027-10-18')->first();
        $this->assertNotNull($newTimetable);
        $response->assertRedirect(route('timetables.show', $newTimetable));
        $response->assertSessionHas('success');

        $this->assertSame('2026年本祭 1日目', $newTimetable->name);
        $this->assertSame('draft', $newTimetable->status);
        $this->assertFalse(Schedule::where('title', '2026年本祭 1日目')->exists());

        // マスターおよび開催回次体制は重複作成されない
        $this->assertSame(2, Section::count());
        $this->assertSame(2, EditionSection::count());

        // Task が日数シフト複製され、TaskGroup は重複作成されない
        $this->assertSame(1, TaskGroup::count());
        $newTask = Task::where('start_at', '2027-10-18 08:30:00')->first();
        $this->assertNotNull($newTask);
        $this->assertSame('コーン設置', $newTask->title);
        $this->assertSame('2027-10-18 09:30:00', $newTask->end_at?->format('Y-m-d H:i:s'));

        // Location / BoothFacilityMaster / SiteMapPlacement は運行複製で増えない
        $this->assertSame(2, Location::count());
        $this->assertSame(1, Area::count());
        $this->assertSame(1, BoothFacilityMaster::where('festival_edition_id', $dataset['edition']->id)->count());
        $this->assertSame(1, SiteBaseMap::count());
        $this->assertSame(1, SiteMapPlacement::where('site_map_id', $dataset['siteMap']->id)->count());

        // 当日運用ログ (SectionRequest / SectionDispatch) は複製されない
        $this->assertSame(0, SectionRequest::whereDate('target_date', '2027-10-18')->count());
        $this->assertSame(0, SectionDispatch::whereDate('target_date', '2027-10-18')->count());
    }

    /**
     * copy_tasks=0 にした場合はタスクが複製されないこと
     */
    public function test_clone_respects_disabled_copy_tasks_option(): void
    {
        $dataset = $this->createSourceTimetableDataset();
        $source = $dataset['sourceTimetable'];

        $this->actingAs($this->operator)->post(route('timetables.store'), [
            'festival_edition_id' => $dataset['edition']->id,
            'source_timetable_id' => $source->id,
            'target_date' => '2026-10-19',
            'name' => '2026年 タスクなし複製',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'copy_tasks' => '0',
        ])->assertRedirect();

        $this->assertSame(0, Task::whereDate('start_at', '2026-10-19')->count());
        $this->assertSame(1, BoothFacilityMaster::where('festival_edition_id', $dataset['edition']->id)->count());
    }

    /**
     * 存在しない複製元IDや重複開催日ではバリデーションエラーとなり、権限のない閲覧ユーザーは403となること
     */
    public function test_clone_validation_and_authorization(): void
    {
        $dataset = $this->createSourceTimetableDataset();
        $source = $dataset['sourceTimetable'];

        $this->actingAs($this->viewer)
            ->post(route('timetables.store'), [
                'source_timetable_id' => $source->id,
                'target_date' => '2026-10-20',
                'name' => '権限なしテスト',
                'start_time' => '08:00',
                'end_time' => '18:00',
            ])
            ->assertForbidden();

        $this->actingAs($this->operator)
            ->post(route('timetables.store'), [
                'source_timetable_id' => 999999,
                'target_date' => '2025-10-18',
                'name' => 'エラーテスト',
                'start_time' => '08:00',
                'end_time' => '18:00',
            ])
            ->assertSessionHasErrors(['source_timetable_id', 'target_date']);
    }
}
