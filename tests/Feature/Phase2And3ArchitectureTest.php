<?php

namespace Tests\Feature;

use App\Actions\Auth\AuthenticateUserAction;
use App\Actions\SiteMap\DownloadSiteMapPdfAction;
use App\DTOs\BoothFacilityFilterDTO;
use App\DTOs\ScheduleFilterDTO;
use App\DTOs\VendorFilterDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\ScheduleCategory;
use App\Enums\ScheduleStatus;
use App\Enums\SectionDispatchStatus;
use App\Enums\SectionRequestStatus;
use App\Enums\SectionRequestType;
use App\Enums\SectionStaffRole;
use App\Enums\SiteMapShape;
use App\Enums\TimetableStatus;
use App\Enums\UserRole;
use App\Http\Requests\PrintTimetableMatrixRequest;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\EditionSection;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\Location;
use App\Models\LocationSchedule;
use App\Models\LocationType;
use App\Models\LogisticsOperation;
use App\Models\LogisticsOperationItem;
use App\Models\OrganizationUnit;
use App\Models\Schedule;
use App\Models\Section;
use App\Models\SectionRequest;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use App\Presenters\LogisticsOperationPresenter;
use App\Presenters\SectionPresenter;
use App\Presenters\TaskPresenter;
use App\Presenters\TimetablePresenter;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Repositories\Eloquent\SiteMapPlacementRepository;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase2And3ArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase2_composite_indexes_exist_in_schema(): void
    {
        $expectedIndexes = [
            'users' => [['role', 'is_active']],
            'jobs' => [['queue', 'reserved_at', 'available_at']],
            'staff' => [['is_active', 'kana', 'name']],
            'timetables' => [['target_date', 'start_time']],
            'task_groups' => [
                ['section_id', 'display_order'],
                ['is_active', 'display_order'],
            ],
            'tasks' => [
                ['task_group_id', 'start_at'],
                ['start_at', 'end_at'],
            ],
            'section_requests' => [
                ['status', 'id'],
                ['target_date', 'section_id', 'status'],
                ['festival_edition_id', 'target_date', 'status'],
                ['section_id', 'status'],
            ],
            'sections' => [
                ['parent_section_id', 'display_order'],
            ],
            'locations' => [
                ['is_active', 'display_order'],
                ['display_order'],
            ],
            'location_schedules' => [['location_id', 'start_at']],
            'areas' => [
                ['is_active', 'display_order', 'id'],
                ['display_order', 'id'],
                ['location_id'],
            ],
            'booth_facility_masters' => [
                ['festival_edition_id', 'category'],
                ['festival_edition_id', 'participation_days'],
                ['festival_edition_id', 'area_id', 'id'],
                ['vendor_id', 'category', 'id'],
            ],
            'site_map_placements' => [
                ['site_map_id', 'booth_facility_master_id'],
                ['site_map_id', 'code'],
                ['site_map_id', 'shape'],
                ['booth_facility_master_id'],
            ],
        ];

        foreach ($expectedIndexes as $table => $columnSets) {
            $indexes = DB::select("PRAGMA index_list('{$table}')");
            $actualColumnSets = [];

            foreach ($indexes as $index) {
                $cols = DB::select("PRAGMA index_info('{$index->name}')");
                usort($cols, static fn (object $a, object $b): int => $a->seqno <=> $b->seqno);
                $actualColumnSets[] = array_map(static fn (object $col): string => (string) $col->name, $cols);
            }

            foreach ($columnSets as $expectedColumns) {
                $this->assertContains(
                    $expectedColumns,
                    $actualColumnSets,
                    "テーブル {$table} に複合インデックス (".implode(', ', $expectedColumns).') が不足しています。'
                );
            }
        }
    }

    public function test_phase2_models_relations_fillable_attributes_and_cascade_delete(): void
    {
        $this->assertNotEmpty((new SiteBaseMap)->getFillable());
        $this->assertNotEmpty((new BoothFacilityMaster)->getFillable());
        $this->assertNotEmpty((new SiteMapPlacement)->getFillable());
        $this->assertInstanceOf(SiteMapPlacementRepository::class, app(SiteMapPlacementRepositoryInterface::class));

        $edition = FestivalEdition::factory()->create();
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $timetable = Timetable::factory()->create(['festival_edition_id' => $edition->id, 'created_by' => $user->id]);
        $staff = Staff::factory()->create(['is_active' => true]);
        $unit = OrganizationUnit::factory()->create(['name' => '実行本部']);
        $unit->staff()->attach($staff->id, ['role' => '本部員', 'display_order' => 10]);

        $masterSection = Section::factory()->create();
        $section = EditionSection::factory()->create(['festival_edition_id' => $edition->id, 'section_id' => $masterSection->id]);
        $section->staffAssignments()->create(['staff_id' => $staff->id, 'role' => SectionStaffRole::Leader->value]);
        $group = TaskGroup::factory()->create(['section_id' => $masterSection->id]);
        $task = Task::factory()->create([
            'task_group_id' => $group->id,
            'start_at' => '2026-10-18 09:00:00',
            'end_at' => '2026-10-18 10:00:00',
        ]);
        $sectionRequest = SectionRequest::create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
            'target_date' => $timetable->target_date->toDateString(),
            'requested_by_staff_id' => $staff->id,
            'request_type' => 'staffing',
            'requested_count' => 2,
            'status' => 'approved',
            'resolved_by_user_id' => $user->id,
            'resolved_at' => now(),
        ]);

        $locType = LocationType::create([
            'name' => 'cascade_test_type',
            'label' => 'カスケード検証',
            'color' => 'indigo',
            'display_order' => 1,
            'is_active' => true,
        ]);
        $location = Location::factory()->create([
            'location_type_id' => $locType->id,
            'created_by' => $user->id,
        ]);
        LocationSchedule::create([
            'location_id' => $location->id,
            'start_at' => '2026-10-18 09:00:00',
            'end_at' => '2026-10-18 17:00:00',
            'availability_status' => 'available',
        ]);
        $equipment = Equipment::factory()->committee($location)->create(['created_by' => $user->id]);
        $operation = LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'from_location_id' => $location->id,
            'to_location_id' => $location->id,
            'witness_staff_id' => $staff->id,
        ]);
        LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $operation->id,
            'equipment_id' => $equipment->id,
            'item_name' => $equipment->name,
        ]);

        $area = Area::create([
            'location_id' => $location->id,
            'name' => 'テストエリア',
            'display_order' => 1,
            'is_active' => true,
        ]);
        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => 'テストブース',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
        ]);
        $baseMap = SiteBaseMap::create([
            'name' => '白地図',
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
            'site_base_map_id' => $baseMap->id,
        ]);
        $placement = SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $master->id,
            'shape' => SiteMapShape::BoothWithTent->value,
        ]);
        $independentSchedule = Schedule::factory()->create([
            'created_by' => $user->id,
            'staff_id' => $staff->id,
        ]);

        // 追加リレーションの検証
        $this->assertSame($user->id, $sectionRequest->resolvedByUser?->id);
        $this->assertCount(1, $staff->organizationUnits);
        $this->assertCount(1, $staff->organizationUnitAssignments);
        $this->assertCount(1, $staff->sectionRequests);
        $this->assertCount(1, $staff->witnessedLogisticsOperations);
        $this->assertCount(1, $edition->boothFacilityMasters);
        $this->assertSame($master->id, $edition->boothFacilityMasters->first()?->id);
        $this->assertCount(1, $edition->sectionRequests);
        $this->assertCount(1, $edition->editionSections);
        $this->assertCount(1, $master->siteMapPlacements);
        $this->assertSame($placement->id, $master->siteMapPlacements->first()?->id);
        $this->assertCount(1, $location->areas);
        $this->assertCount(1, $user->timetables);
        $this->assertCount(1, $user->schedules);
        $this->assertCount(1, $user->resolvedSectionRequests);

        // TimetableRepository::delete() 実行後、班体制・要請・タスクは運行日に依存しないため維持されること
        app(TimetableRepositoryInterface::class)->delete($timetable);

        $this->assertDatabaseCount('timetables', 0);
        $this->assertDatabaseCount('edition_sections', 1);
        $this->assertDatabaseCount('sections', 1);
        $this->assertDatabaseCount('task_groups', 1);
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseCount('section_dispatches', 0);
        $this->assertDatabaseCount('section_requests', 1);
        $this->assertDatabaseCount('locations', 1);
        $this->assertDatabaseCount('location_schedules', 1);
        $this->assertDatabaseCount('logistics_operations', 1);
        $this->assertDatabaseCount('areas', 1);
        $this->assertDatabaseCount('booth_facility_masters', 1);
        $this->assertDatabaseCount('site_base_maps', 1);
        $this->assertDatabaseCount('site_map_placements', 1);
        $this->assertDatabaseCount('schedules', 1);
        $this->assertDatabaseHas('schedules', ['id' => $independentSchedule->id]);

        // 開催回次削除時はブース・設備マスター・配置・回次班体制もカスケード削除されること
        $edition->delete();
        $this->assertDatabaseCount('booth_facility_masters', 0);
        $this->assertDatabaseCount('site_map_placements', 0);
        $this->assertDatabaseCount('edition_sections', 0);
    }

    public function test_phase3_enums_dtos_and_presenters_work_consistently(): void
    {
        $enumClasses = [
            TimetableStatus::class,
            ScheduleCategory::class,
            ScheduleStatus::class,
            SectionDispatchStatus::class,
            SectionRequestType::class,
            SectionRequestStatus::class,
            UserRole::class,
        ];

        foreach ($enumClasses as $enumClass) {
            $options = $enumClass::options();
            $values = $enumClass::values();
            $this->assertNotEmpty($options);
            $this->assertSame(array_keys($options), $values);
            foreach ($enumClass::cases() as $case) {
                $this->assertNotSame('', $case->label());
            }
        }

        // Memoized Schedule::presenter() と各 Presenter の検証
        $schedule = new Schedule(['category' => 'committee', 'status' => 'planned']);
        $this->assertSame($schedule->presenter(), $schedule->presenter());
        $this->assertSame('🤝', $schedule->presenter()->categoryIcon());
        $this->assertStringContainsString('indigo', $schedule->presenter()->categoryBadgeClass());
        $this->assertStringContainsString('blue', $schedule->presenter()->statusBadgeClass());

        Carbon::setTestNow(Carbon::create(2026, 10, 17, 10, 0, 0, 'Asia/Tokyo'));
        try {
            $t1 = Timetable::factory()->make(['target_date' => '2026-10-17']);
            $t2 = Timetable::factory()->make(['target_date' => '2026-10-18']);
            $this->assertSame('2026年10月17日(土) 〜 10月18日(日) 開催', TimetablePresenter::formatEventDateRange(new EloquentCollection([$t1, $t2])));
            $this->assertStringContainsString('emerald', (new TimetablePresenter($t1))->statusBadgeClass());
        } finally {
            Carbon::setTestNow();
        }

        $operation = LogisticsOperation::factory()->make([
            'day_phase' => 'pre_day',
            'status' => 'planned',
            'target_date' => '2026-10-16',
            'start_time' => '09:00',
        ]);
        $operationPresenter = new LogisticsOperationPresenter($operation);
        $this->assertStringContainsString('amber', $operationPresenter->phaseBadgeClass());

        $section = new Section(['color' => 'sky']);
        $sectionPresenter = new SectionPresenter($section);
        $this->assertSame('bg-sky-50', $sectionPresenter->colorClasses()['bg']);

        $task = new Task([
            'title' => 'プレゼンター確認',
            'start_at' => '2026-10-17 09:00:00',
            'end_at' => '2026-10-17 11:00:00',
        ]);
        $taskPresenter = new TaskPresenter($task);
        $this->assertSame('09:00〜11:00', $taskPresenter->timeRange());
        $this->assertSame('10/17(土) 09:00〜11:00', $taskPresenter->dateTimeRange());

        // Filter DTO の検証
        $vendorFilter = VendorFilterDTO::fromArray(['search' => '屋台', 'sort' => 'name', 'per_page' => '30']);
        $this->assertSame('屋台', $vendorFilter->search);
        $this->assertSame('name', $vendorFilter->sort);
        $this->assertNull($vendorFilter->direction);
        $this->assertSame(50, $vendorFilter->perPage);

        $masterFilter = BoothFacilityFilterDTO::fromArray([
            'categories' => 'goza_outdoor_cooking,headquarters',
            'area_id' => '5',
            'per_page' => '25',
        ]);
        $this->assertSame(['goza_outdoor_cooking', 'headquarters'], $masterFilter->categories);
        $this->assertSame(5, $masterFilter->areaId);
        $this->assertSame(50, BoothFacilityFilterDTO::PER_PAGE);

        $noneMasterFilter = BoothFacilityFilterDTO::fromArray(['categories' => 'none']);
        $this->assertSame([], $noneMasterFilter->categories);
        $this->assertTrue($noneMasterFilter->isNoneSelected());

        $allMasterFilter = BoothFacilityFilterDTO::fromArray([
            'categories' => implode(',', BoothFacilityCategory::values()),
        ]);
        $this->assertNull($allMasterFilter->categories);

        $scheduleFilter = ScheduleFilterDTO::fromArray(['category' => 'committee', 'staff_id' => '12', 'tab' => 'past']);
        $this->assertSame(12, $scheduleFilter->staffId);
        $this->assertSame('past', $scheduleFilter->tab);
        $this->assertSame(100, $scheduleFilter->perPage);
    }

    public function test_phase3_actions_form_requests_and_service_domain_rules(): void
    {
        // 1. AuthenticateUserAction が last_login_at を更新すること
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'password' => Hash::make('secret-password'),
            'last_login_at' => null,
        ]);
        $loggedInUser = app(AuthenticateUserAction::class)->execute(
            email: $admin->email,
            password: 'secret-password',
            remember: false,
            ipAddress: '127.0.0.1',
        );
        $this->assertSame($admin->id, $loggedInUser->id);
        $this->assertNotNull($admin->fresh()->last_login_at);

        // 2. SiteMapPlacement + DownloadSiteMapPdfAction
        $activeTimetable = Timetable::factory()->active()->create();
        $baseMap = SiteBaseMap::create([
            'name' => '平面図',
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
        $archEdition = FestivalEdition::factory()->create();
        $activeTimetable->update(['festival_edition_id' => $archEdition->id]);
        $archSiteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $archEdition->id,
            'site_base_map_id' => $baseMap->id,
        ]);
        $archArea = Area::factory()->create();
        $archMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $archEdition->id,
            'area_id' => $archArea->id,
            'name' => 'アーカイブブース',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $archSiteMap->id,
            'booth_facility_master_id' => $archMaster->id,
            'code' => 'A01',
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 120.0,
            'pos_y' => 220.0,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $pdfResponse = app(DownloadSiteMapPdfAction::class)->execute($archSiteMap);
        $this->assertSame('application/pdf', $pdfResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        // 4. ReorderOrganizationUnitsRequest の検証（存在しないIDで422、正常IDで200）
        $u1 = OrganizationUnit::factory()->create(['display_order' => 10]);
        $u2 = OrganizationUnit::factory()->create(['display_order' => 20]);
        $this->actingAs($admin);
        $this->postJson(route('organizations.reorder'), ['ids' => [$u1->id, 999999]])->assertStatus(422);
        $this->postJson(route('organizations.reorder'), ['ids' => [$u2->id, $u1->id]])->assertOk();
        $this->assertSame(10, $u2->fresh()->display_order);

        // 5. PrintTimetableMatrixRequest の section_ids パースと DestroySiteMapPlacementRequest の認可・検証
        $matrixRequest = PrintTimetableMatrixRequest::create('/print-matrix', 'GET', ['section_ids' => '12,0,-1,34']);
        $this->assertSame([12, 34], $matrixRequest->sectionIds());
        $section = Section::factory()->create();
        $this->get(route('timetables.print-matrix', [
            'timetable' => $activeTimetable,
            'section_ids' => (string) $section->id,
            'show_all_sections' => '1',
            'preview' => 1,
        ]))->assertOk();

        $placementToDelete = SiteMapPlacement::where('booth_facility_master_id', $archMaster->id)->firstOrFail();
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->actingAs($viewer)
            ->deleteJson(route('site-maps.booth-placements.destroy', [$archSiteMap, $placementToDelete]))
            ->assertStatus(403);
        $this->actingAs($admin)
            ->deleteJson(route('site-maps.booth-placements.destroy', [$archSiteMap, $placementToDelete]))
            ->assertOk();

        // 6. ScheduleService::deleteSchedule() で運行カテゴリ予定も削除可能であること
        $operationSchedule = Schedule::factory()->create(['category' => ScheduleCategory::Operation->value]);
        $this->assertTrue(app(ScheduleService::class)->deleteSchedule($operationSchedule));
        $this->assertDatabaseMissing('schedules', ['id' => $operationSchedule->id]);
    }
}
