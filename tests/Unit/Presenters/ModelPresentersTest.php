<?php

namespace Tests\Unit\Presenters;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsOperationStatus;
use App\Enums\LogisticsOperationType;
use App\Enums\LogisticsOperatorType;
use App\Enums\SectionRequestStatus;
use App\Enums\SectionRequestType;
use App\Enums\SiteMapShape;
use App\Enums\TimetableStatus;
use App\Enums\UserRole;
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
use App\Models\Vendor;
use App\Presenters\SectionPresenter;
use App\Presenters\TimetablePresenter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelPresentersTest extends TestCase
{
    use RefreshDatabase;

    public function test_organization_unit_and_staff_presenters(): void
    {
        $unit = OrganizationUnit::factory()->create(['name' => '誘導班']);
        $staffA = Staff::factory()->executive()->create([
            'name' => '佐藤 太郎',
            'affiliation' => '実行委員長',
            'access_token' => 'token_alpha_12345',
        ]);
        $staffB = Staff::factory()->executiveBoard()->create([
            'name' => '鈴木 花子',
            'affiliation' => '  前実行委員長  ',
        ]);
        $staffC = Staff::factory()->create([
            'name' => '高橋 次郎',
            'affiliation' => null,
        ]);
        $staffD = Staff::factory()->external()->create([
            'name' => '田中 三郎',
            'affiliation' => '',
        ]);

        $unit->staff()->attach($staffA->id, ['role' => '班長', 'display_order' => 10]);
        $unit->staff()->attach($staffB->id, ['role' => '副班長', 'display_order' => 20]);
        $unit->staff()->attach($staffC->id, ['role' => '班員', 'display_order' => 30]);
        $unit->staff()->attach($staffD->id, ['role' => '外部協力', 'display_order' => 40]);

        $loadedUnit = OrganizationUnit::with('staff')->findOrFail($unit->id);
        $this->assertSame('佐藤 太郎, 鈴木 花子, 高橋 次郎, 田中 三郎', $loadedUnit->presenter()->staffNamesDisplay());
        $this->assertSame('佐藤 太郎（幹事）, 鈴木 花子（幹事会）, 高橋 次郎, 田中 三郎（外部）', $loadedUnit->presenter()->staffNamesWithAttributeDisplay());
        $this->assertSame('★佐藤 太郎, ☆鈴木 花子, 高橋 次郎, 田中 三郎', $loadedUnit->presenter()->staffNamesForPdfDisplay());
        $this->assertSame([
            ['mark' => '★', 'name' => '佐藤 太郎', 'affiliation' => '実行委員長'],
            ['mark' => '☆', 'name' => '鈴木 花子', 'affiliation' => '前実行委員長'],
            ['mark' => '', 'name' => '高橋 次郎', 'affiliation' => ''],
            ['mark' => '', 'name' => '田中 三郎', 'affiliation' => ''],
        ], $loadedUnit->presenter()->pdfStaffItems());

        $assignmentLoadedUnit = OrganizationUnit::with('staffAssignments.staff')->findOrFail($unit->id);
        $this->assertSame('佐藤 太郎, 鈴木 花子, 高橋 次郎, 田中 三郎', $assignmentLoadedUnit->presenter()->staffNamesDisplay());
        $this->assertSame('★佐藤 太郎, ☆鈴木 花子, 高橋 次郎, 田中 三郎', $assignmentLoadedUnit->presenter()->staffNamesForPdfDisplay());
        $this->assertSame([
            ['mark' => '★', 'name' => '佐藤 太郎', 'affiliation' => '実行委員長'],
            ['mark' => '☆', 'name' => '鈴木 花子', 'affiliation' => '前実行委員長'],
            ['mark' => '', 'name' => '高橋 次郎', 'affiliation' => ''],
            ['mark' => '', 'name' => '田中 三郎', 'affiliation' => ''],
        ], $assignmentLoadedUnit->presenter()->pdfStaffItems());

        $this->assertSame('幹事', $staffA->presenter()->attributeLabel());
        $this->assertTrue($staffA->isExecutiveGroup());
        $this->assertTrue($staffA->presenter()->isExecutiveGroup());
        $this->assertSame('★', $staffA->presenter()->pdfMark());
        $this->assertSame('★佐藤 太郎', $staffA->presenter()->pdfDisplayName());
        $this->assertSame('佐藤 太郎（幹事）', $staffA->presenter()->nameWithAttribute());

        $this->assertSame('幹事会', $staffB->presenter()->attributeLabel());
        $this->assertTrue($staffB->isExecutiveGroup());
        $this->assertSame('☆', $staffB->presenter()->pdfMark());
        $this->assertSame('☆鈴木 花子', $staffB->presenter()->pdfDisplayName());
        $this->assertSame('鈴木 花子（幹事会）', $staffB->presenter()->nameWithAttribute());

        $this->assertSame('一般', $staffC->presenter()->attributeLabel());
        $this->assertFalse($staffC->isExecutiveGroup());
        $this->assertSame('', $staffC->presenter()->pdfMark());
        $this->assertSame('高橋 次郎', $staffC->presenter()->pdfDisplayName());
        $this->assertSame('高橋 次郎', $staffC->presenter()->nameWithAttribute());

        $this->assertSame('外部', $staffD->presenter()->attributeLabel());
        $this->assertFalse($staffD->isExecutiveGroup());
        $this->assertSame('', $staffD->presenter()->pdfMark());
        $this->assertSame('田中 三郎', $staffD->presenter()->pdfDisplayName());
        $this->assertSame('田中 三郎（外部）', $staffD->presenter()->nameWithAttribute());

        $this->assertSame(
            route('staff.myshift', ['token' => 'token_alpha_12345']),
            $staffA->presenter()->myShiftUrl(),
        );
    }

    public function test_location_and_location_schedule_presenters(): void
    {
        $type = LocationType::factory()->create(['name' => 'warehouse', 'label' => '倉庫']);
        $location = Location::factory()->create(['location_type_id' => $type->id, 'name' => '番所倉庫']);
        $location->load('type');

        $this->assertSame('倉庫', $location->presenter()->typeLabel());

        $available = LocationSchedule::factory()->create([
            'location_id' => $location->id,
            'availability_status' => 'available',
        ]);
        $unavailable = LocationSchedule::factory()->create([
            'location_id' => $location->id,
            'availability_status' => 'unavailable',
        ]);

        $this->assertSame('利用可（確保済）', $available->presenter()->availabilityStatusLabel());
        $this->assertStringContainsString('emerald', $available->presenter()->availabilityStatusBadgeClass());
        $this->assertSame('未確保（調整中）', $unavailable->presenter()->availabilityStatusLabel());
        $this->assertStringContainsString('amber', $unavailable->presenter()->availabilityStatusBadgeClass());
    }

    public function test_equipment_and_logistics_presenters(): void
    {
        $location = Location::factory()->create(['name' => '番所地下倉庫']);
        $committeeEq = Equipment::factory()->committee()->create([
            'name' => 'テント',
            'unit' => '張',
            'storage_location_id' => $location->id,
        ]);
        $committeeEq->load('storageLocation');

        $this->assertSame('張', $committeeEq->unit);
        $this->assertSame('番所地下倉庫', $committeeEq->presenter()->storageLocationName());
        $this->assertSame('番所地下倉庫', $committeeEq->presenter()->resolvedStorageLocationLabel());
        $eqPayload = $committeeEq->presenter()->toModalPayload();
        $this->assertSame(route('equipments.update', $committeeEq), $eqPayload['update_url']);
        $this->assertSame('張', $eqPayload['unit']);

        $rentalEq = Equipment::factory()->rental()->create([
            'name' => 'レンタル発電機',
            'specification' => '3kVA',
            'unit' => '台',
        ]);
        $rentalPayload = $rentalEq->presenter()->toModalPayload();
        $this->assertSame('台', $rentalPayload['unit']);
        $this->assertArrayNotHasKey('quantity', $rentalPayload);
        $this->assertSame('3kVA', $rentalPayload['specification']);

        $edition = FestivalEdition::factory()->create();
        $operation = LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'day_phase' => LogisticsDayPhase::PreDay->value,
            'operation_type' => LogisticsOperationType::Move->value,
            'status' => LogisticsOperationStatus::InProgress->value,
            'operator_type' => LogisticsOperatorType::Committee->value,
            'target_date' => '2026-10-16',
            'start_time' => '09:00:00',
            'end_time' => '10:30:00',
            'from_location_id' => $location->id,
            'to_location_id' => null,
            'to_location' => '北川交差点',
        ]);
        LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $operation->id,
            'equipment_id' => $committeeEq->id,
            'item_name' => $committeeEq->name,
            'quantity' => 3,
            'unit' => '張',
            'quantity_note' => '本部用',
            'is_checked' => true,
        ]);
        $operation->load(['items.equipment', 'fromLocationModel', 'toLocationModel', 'section', 'witnessStaff']);

        $this->assertSame('09:00〜10:30', $operation->presenter()->formattedTimeRange());
        $this->assertSame('番所地下倉庫', $operation->presenter()->resolvedFromLocation());
        $this->assertSame('北川交差点', $operation->presenter()->resolvedToLocation());
        $this->assertSame(1, $operation->presenter()->checkedItemsCount());
        $this->assertSame(1, $operation->presenter()->totalItemsCount());
        $this->assertSame('1/1品目 検品済', $operation->presenter()->itemsProgressLabel());
        $this->assertStringContainsString('amber', $operation->presenter()->phaseBadgeClass());
        $this->assertNotSame('', $operation->presenter()->ganttBadgeClass());
        $this->assertSame('border-indigo-300 bg-indigo-50/20', $operation->presenter()->cardHighlightClass());
        $this->assertSame(
            route('logistics.operations.update', $operation),
            $operation->presenter()->toModalPayload()['update_url'],
        );
    }

    public function test_site_layout_and_vendor_presenters(): void
    {
        $baseMap = SiteBaseMap::factory()->create([
            'name' => 'テスト白地図',
            'svg_path' => 'maps/custom/sample.svg',
            'pdf_path' => 'maps/custom/sample.pdf',
            'is_default' => false,
            'is_active' => true,
        ]);
        $baseMapPayload = $baseMap->presenter()->toModalPayload();
        $this->assertFalse($baseMapPayload['is_preset_asset']);
        $this->assertSame(asset('maps/custom/sample.svg'), $baseMapPayload['svg_url']);
        $this->assertSame(route('site-base-maps.update', $baseMap), $baseMapPayload['update_url']);

        $location = Location::factory()->create(['name' => '北川駐車場']);
        $area = Area::factory()->create(['name' => '北川エリア', 'location_id' => $location->id]);
        $area->load('location.type');
        $areaPayload = $area->presenter()->toModalPayload();
        $this->assertSame('北川駐車場', $areaPayload['location_name']);
        $this->assertSame(route('areas.update', $area), $areaPayload['update_url']);

        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->create(['festival_edition_id' => $edition->id]);
        $vendor = Vendor::create(['name' => '宿場商店', 'contact_person' => '田中', 'contact' => '090-0000-0000']);

        $boothCategory = BoothFacilityCategory::GozaGeneralGoods;
        $boothType = BoothType::cases()[0];
        $facilityCategory = BoothFacilityCategory::WaterSupply;

        $boothMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => null,
            'category' => $boothCategory->value,
            'booth_type' => $boothType->value,
            'vendor_id' => $vendor->id,
        ]);
        $baseMap = SiteBaseMap::firstOrCreate(
            ['name' => 'プレゼンターテスト白地図'],
            [
                'cad_version' => '260927',
                'paper_size' => 'A3',
                'scale_ratio' => 7.0866,
                'width_meters' => 118.8,
                'height_meters' => 168.0,
                'svg_path' => 'maps/test.svg',
                'pdf_path' => 'maps/test.pdf',
                'viewbox' => '0 0 842 1191',
                'is_default' => false,
                'is_active' => true,
            ]
        );
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $boothMaster->id,
            'code' => 'B-01',
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 100.0,
            'pos_y' => 100.0,
            'width' => 14.0,
            'height' => 14.0,
        ]);
        $boothMaster->load(['vendor', 'area', 'siteMapPlacements']);

        $this->assertSame('宿場商店', $boothMaster->presenter()->displayName());
        $this->assertSame($boothCategory->label(), $boothMaster->presenter()->categoryLabel());
        $this->assertSame($boothCategory->badgeClasses(), $boothMaster->presenter()->categoryBadgeClasses());
        $this->assertSame('両日', $boothMaster->presenter()->participationDayLabel());

        $facilityMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => '給水所',
            'category' => $facilityCategory->value,
        ]);
        $this->assertSame('給水所', $facilityMaster->presenter()->displayName());
        $this->assertSame($facilityCategory->label(), $facilityMaster->presenter()->categoryLabel());

        $vendor->load('boothFacilityMasters.area', 'boothFacilityMasters.vendor', 'boothFacilityMasters.siteMapPlacements');
        $boothsList = $vendor->presenter()->boothsDetailList();
        $this->assertCount(1, $boothsList);
        $this->assertSame('B-01', $boothsList[0]['code']);
        $this->assertSame('北川エリア', $boothsList[0]['area']);
    }

    public function test_timetable_section_task_and_section_request_presenters(): void
    {
        $now = Carbon::create(2026, 10, 17, 9, 0, 0, 'Asia/Tokyo');
        Carbon::setTestNow($now);

        try {
            $timetable = Timetable::factory()->create([
                'target_date' => '2026-10-17',
            ]);
            $this->assertSame('土', $timetable->presenter()->weekdayLabel());
            $this->assertSame(TimetableStatus::Active->label(), $timetable->presenter()->statusLabel());
            $this->assertSame('🟢', $timetable->presenter()->statusIcon());
            $this->assertSame('開催日程準備中', TimetablePresenter::formatEventDateRange(new EloquentCollection));
        } finally {
            Carbon::setTestNow();
        }

        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $leadStaff = Staff::factory()->create(['name' => '宮永 健一']);
        $fixedStaff = Staff::factory()->create(['name' => '佐藤 花子']);

        $section = Section::factory()->create(['name' => '誘導班', 'color' => 'sky', 'icon' => '🚩']);
        $eSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $section->id,
        ]);
        $eSection->staffAssignments()->create([
            'staff_id' => $leadStaff->id,
            'role' => 'leader',
        ]);
        $eSection->staffAssignments()->create([
            'staff_id' => $fixedStaff->id,
            'role' => 'member',
            'is_day_of' => false,
            'is_fixed' => false,
        ]);

        $taskGroup = TaskGroup::factory()->create([
            'name' => '誘導グループ',
            'icon' => '🚩',
            'color' => 'sky',
            'section_id' => $section->id,
        ]);

        $task = Task::factory()->create([
            'task_group_id' => $taskGroup->id,
            'title' => '会場警備',
            'start_at' => '2026-10-17 09:00:00',
            'end_at' => '2026-10-17 11:30:00',
            'content' => 'ゲート前の混雑誘導',
        ]);

        $requestType = SectionRequestType::cases()[0];
        $requestStatus = SectionRequestStatus::cases()[0];
        $sectionRequest = SectionRequest::create([
            'festival_edition_id' => $edition->id,
            'section_id' => $section->id,
            'target_date' => '2026-10-17',
            'requested_by_staff_id' => $leadStaff->id,
            'request_type' => $requestType->value,
            'requested_count' => 2,
            'reason' => '混雑対応',
            'status' => $requestStatus->value,
        ]);

        $section->load(['editionSections.festivalEdition', 'taskGroups']);
        $this->assertSame('🚩', $section->presenter()->iconLabel());
        $this->assertSame('🚩', $section->presenter()->matrixIconLabel());
        $sectionPayload = $section->presenter()->toModalPayload();
        $this->assertSame('スカイ（空）', $sectionPayload['color_label']);
        $this->assertSame(1, $sectionPayload['task_groups_count']);
        $this->assertCount(1, $sectionPayload['task_groups']);
        $this->assertSame('誘導グループ', $sectionPayload['task_groups'][0]['name']);
        $this->assertStringContainsString('sky', SectionPresenter::timelineBadgeClassFor('sky'));

        $eSection->load(['festivalEdition', 'section.taskGroups', 'staffAssignments.staff']);
        $task->load(['taskGroup.section']);
        $this->assertSame('宮永', $eSection->presenter()->leadShortName());
        $this->assertSame('（宮永さん）', $eSection->presenter()->pdfLeadSuffix());
        $eSectionPayload = $eSection->presenter()->toModalPayload();
        $this->assertSame('誘導班', $eSectionPayload['name']);
        $this->assertArrayHasKey('description', $eSectionPayload);
        $this->assertSame('🚩', $eSectionPayload['icon']);
        $this->assertArrayHasKey('section_type', $eSectionPayload);
        $this->assertArrayHasKey('lead_role_label', $eSectionPayload);
        $this->assertSame([$leadStaff->id], $eSectionPayload['leader_staff_ids']);
        $this->assertSame([$fixedStaff->id], $eSectionPayload['member_staff_ids']);
        $this->assertCount(2, $eSectionPayload['member_assignments']);
        $this->assertCount(1, $eSectionPayload['task_groups']);

        $taskGroup->load(['section', 'tasks']);
        $groupPayload = $taskGroup->presenter()->toModalPayload();
        $this->assertSame('誘導グループ', $groupPayload['name']);
        $this->assertSame('誘導班', $groupPayload['section_name']);
        $this->assertFalse($groupPayload['is_unassigned']);
        $this->assertSame(1, $groupPayload['tasks_count']);
        $this->assertSame(route('task-groups.update', $taskGroup), $groupPayload['update_url']);
        $this->assertSame(route('task-groups.assign-section', $taskGroup), $groupPayload['assign_section_url']);

        $this->assertSame('09:00〜11:30', $task->presenter()->timeRange());
        $this->assertSame('10/17(土) 09:00〜11:30', $task->presenter()->dateTimeRange());
        $this->assertSame('誘導グループ', $task->presenter()->groupNameLabel());
        $this->assertSame('誘導班', $task->presenter()->sectionNameLabel());
        $this->assertSame('🚩', $task->presenter()->sectionIconLabel());
        $this->assertSame(route('tasks.update', $task), $task->presenter()->toModalPayload()['update_url']);

        $this->assertSame($requestType->label(), $sectionRequest->presenter()->typeLabel());
        $this->assertSame($requestStatus->label(), $sectionRequest->presenter()->statusLabel());

        $admin = User::factory()->create(['name' => '管理 太郎', 'role' => UserRole::Admin->value, 'is_active' => true]);
        $operator = User::factory()->create(['name' => '運用 花子', 'role' => UserRole::Operator->value, 'is_active' => false]);
        $this->assertSame('管理者', $admin->presenter()->roleLabel());
        $this->assertSame('🛡️', $admin->presenter()->roleIcon());
        $this->assertSame('有効', $admin->presenter()->statusLabel());
        $adminSelfPayload = $admin->presenter()->toModalPayload($admin);
        $this->assertTrue($adminSelfPayload['is_self']);
        $this->assertFalse($adminSelfPayload['can_edit_role_and_status']);
        $operatorPayload = $operator->presenter()->toModalPayload($admin);
        $this->assertFalse($operatorPayload['is_self']);
        $this->assertTrue($operatorPayload['can_edit_role_and_status']);
        $this->assertSame('停止中', $operator->presenter()->statusLabel());
    }
}
