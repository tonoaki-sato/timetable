<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\ParticipationDay;
use App\Enums\SectionStaffRole;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\BoothFacilityMasterEquipment;
use App\Models\EditionPdfSnapshot;
use App\Models\EditionSection;
use App\Models\Equipment;
use App\Models\EquipmentRentalPrice;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayItemSale;
use App\Models\GozaFeeMaster;
use App\Models\GozaIncident;
use App\Models\GozaItem;
use App\Models\Location;
use App\Models\LocationSchedule;
use App\Models\OrganizationUnit;
use App\Models\RentalBreakdownGroup;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
use App\Models\Section;
use App\Models\SectionDispatch;
use App\Models\SectionRequest;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapBarricade;
use App\Models\SiteMapCallout;
use App\Models\SiteMapCone;
use App\Models\SiteMapConeBar;
use App\Models\SiteMapPlacement;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorEvaluation;
use App\Models\VendorRelation;
use App\Models\VisitorMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentSecurityPolicyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * WebリクエストのレスポンスにCSPヘッダーが付与され、セキュアなNonceを含み、'unsafe-inline' や 'unsafe-eval' が含まれず厳格に保護されていること
     */
    public function test_csp_header_is_strictly_enforced_without_unsafe_inline_or_eval(): void
    {
        $user = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertNotNull($csp);
        $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[a-zA-Z0-9_\-]+'/", $csp);
        $this->assertStringNotContainsString('static.line-scdn.net', $csp);
        $this->assertStringNotContainsString('access.line.me', $csp);
        $this->assertStringContainsString("style-src 'self' https://fonts.bunny.net", $csp);
        $this->assertStringContainsString("form-action 'self'", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);

        // 各種セキュリティヘッダーの検証
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    /**
     * JSONレスポンスにも基本セキュリティヘッダーが付与されること（HTML向けCSPは付与しない）
     */
    public function test_json_responses_receive_baseline_security_headers(): void
    {
        $user = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->getJson(route('search.quick', ['q' => 'test']));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $this->assertNull($response->headers->get('Content-Security-Policy'));
    }

    /**
     * 主要Web画面およびマイシフト画面のHTML本文にCSP違反となるインラインイベントハンドラやスタイルが含まれていないこと
     */
    public function test_web_routes_have_no_inline_event_handlers_violating_csp(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $staff = Staff::factory()->executive()->create([
            'is_active' => true,
        ]);
        $boardStaff = Staff::factory()->executiveBoard()->create(['is_active' => true]);
        $externalStaff = Staff::factory()->external()->create(['is_active' => true]);

        $orgRoot = OrganizationUnit::factory()->create(['name' => 'CSP検証用実行委員会']);
        $orgLeaf = OrganizationUnit::factory()->create(['name' => 'CSP検証用班', 'parent_id' => $orgRoot->id]);
        $orgRoot->staff()->attach($staff->id, ['display_order' => 10]);
        $orgLeaf->staff()->attach($boardStaff->id, ['display_order' => 10]);
        $orgLeaf->staff()->attach($externalStaff->id, ['display_order' => 20]);

        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $timetable = Timetable::factory()->create(['festival_edition_id' => $edition->id]);
        $hqMaster = Section::factory()->headquarters()->create(['name' => 'CSP本部班']);
        $hqSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $hqMaster->id,
        ]);
        $hqSection->members()->attach([$boardStaff->id]);
        $masterSection = Section::factory()->create([
            'name' => 'CSP検証用担当班',
            'description' => 'CSP検証用標準役割',
        ]);
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
            'notes' => 'CSP検証用当日メモ',
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $staff->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        $assignedGroup = TaskGroup::factory()->create([
            'name' => 'CSP検証グループ',
            'section_id' => $masterSection->id,
        ]);
        $unassignedGroup = TaskGroup::factory()->unassigned()->create([
            'name' => 'CSP未割当グループ',
        ]);
        $task = Task::factory()->create([
            'task_group_id' => $assignedGroup->id,
            'task_type' => 'spot',
            'start_at' => $timetable->target_date->format('Y-m-d').' 10:00:00',
            'end_at' => $timetable->target_date->format('Y-m-d').' 11:00:00',
        ]);
        $routineTask = Task::factory()->routine()->create([
            'task_group_id' => $assignedGroup->id,
            'start_at' => $timetable->target_date->format('Y-m-d').' 09:00:00',
            'end_at' => $timetable->target_date->format('Y-m-d').' 12:00:00',
        ]);
        Task::factory()->create([
            'task_group_id' => $unassignedGroup->id,
            'task_type' => 'spot',
            'start_at' => $timetable->target_date->format('Y-m-d').' 13:00:00',
            'end_at' => $timetable->target_date->format('Y-m-d').' 14:00:00',
        ]);
        SectionRequest::create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
            'target_date' => $timetable->target_date->toDateString(),
            'requested_by_staff_id' => $staff->id,
            'request_type' => 'staffing',
            'requested_count' => 1,
            'status' => 'pending',
            'reason' => 'CSP検証要請',
        ]);
        SectionDispatch::create([
            'festival_edition_id' => $edition->id,
            'target_date' => $timetable->target_date->toDateString(),
            'source_section_id' => $hqMaster->id,
            'target_section_id' => $masterSection->id,
            'staff_id' => $boardStaff->id,
            'status' => 'dispatched',
            'dispatched_at' => now(),
            'notes' => 'CSP検証応援',
        ]);
        $section->members()->syncWithoutDetaching([$staff->id]);
        $location = Location::factory()->create();
        LocationSchedule::create([
            'location_id' => $location->id,
            'start_at' => now()->subHours(3),
            'end_at' => now()->subHour(),
            'availability_status' => 'available',
        ]);
        LocationSchedule::create([
            'location_id' => $location->id,
            'start_at' => now()->subMinutes(30),
            'end_at' => now()->addHours(2),
            'availability_status' => 'available',
        ]);
        LocationSchedule::create([
            'location_id' => $location->id,
            'start_at' => now()->addDay(),
            'end_at' => now()->addDay()->addHours(3),
            'availability_status' => 'unavailable',
        ]);
        Equipment::factory()->committee()->create([
            'name' => 'CSP検証用機材',
            'storage_location_id' => $location->id,
        ]);
        $cspRentalEquip = Equipment::factory()->rental()->create([
            'name' => 'CSP検証用レンタル機材',
            'specification' => '1.5k×2k',
        ]);
        EquipmentRentalPrice::create([
            'equipment_id' => $cspRentalEquip->id,
            'unit_price' => 8000,
            'revised_at' => '2026-09-01',
            'note' => 'CSP検証用改定メモ',
            'created_by' => $user->id,
        ]);
        $baseMap = SiteBaseMap::factory()->asDefault()->create([
            'name' => 'CSP検証用白地図',
        ]);
        $boothSiteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
            'title' => 'CSP検証ブース配置図',
        ]);
        $coneSiteMap = SiteMap::factory()->cone()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
            'title' => 'CSP検証コーン配置図',
        ]);
        $logisticsSiteMap = SiteMap::factory()->logisticsRoute()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
            'title' => 'CSP検証搬入搬出経路図',
        ]);
        $coneA = SiteMapCone::create([
            'site_map_id' => $coneSiteMap->id,
            'equipment_id' => $cspRentalEquip->id,
            'pos_x' => 300.0,
            'pos_y' => 300.0,
        ]);
        $coneB = SiteMapCone::create([
            'site_map_id' => $coneSiteMap->id,
            'equipment_id' => $cspRentalEquip->id,
            'pos_x' => 314.17,
            'pos_y' => 300.0,
        ]);
        SiteMapConeBar::create([
            'site_map_id' => $coneSiteMap->id,
            'equipment_id' => $cspRentalEquip->id,
            'start_cone_id' => $coneA->id,
            'end_cone_id' => $coneB->id,
        ]);
        SiteMapBarricade::create([
            'site_map_id' => $coneSiteMap->id,
            'equipment_id' => $cspRentalEquip->id,
            'barricade_type' => 'type_a',
            'pos_x' => 350.0,
            'pos_y' => 350.0,
        ]);
        SiteMapCallout::create([
            'site_map_id' => $boothSiteMap->id,
            'show_leader' => false,
            'anchor_x' => 200.0,
            'anchor_y' => 150.0,
            'box_x' => 160.0,
            'box_y' => 130.0,
            'title' => 'CSP独立メモ',
            'body' => 'ブース配置図メモテスト',
            'color_theme' => 'slate',
        ]);
        SiteMapCallout::create([
            'site_map_id' => $coneSiteMap->id,
            'show_leader' => true,
            'target_cone_id' => $coneA->id,
            'anchor_x' => 300.0,
            'anchor_y' => 300.0,
            'box_x' => 320.0,
            'box_y' => 270.0,
            'body' => 'CSP検証用注意事項',
        ]);
        $area = Area::factory()->forLocation($location)->create([
            'name' => 'CSP検証用エリア',
            'notes' => 'CSP検証メモ',
        ]);
        $vendor = Vendor::create([
            'name' => 'CSP検証出店者',
            'contact_person' => '検証 太郎',
            'contact' => '090-0000-1111',
        ]);
        $cspRentalOrder = RentalOrder::create([
            'festival_edition_id' => $edition->id,
            'vendor_name' => '株式会社オーバーカム',
            'tax_rate' => 10.0,
            'notes' => 'CSP検証メモ',
            'updated_by' => $user->id,
        ]);
        RentalBreakdownGroup::factory()->create([
            'festival_edition_id' => $edition->id,
            'sub_label' => '◆全体',
            'name' => 'CSP検証グループ',
            'show_summary_column' => true,
            'is_visible' => true,
        ]);
        RentalOrderLine::create([
            'rental_order_id' => $cspRentalOrder->id,
            'line_type' => 'equipment',
            'equipment_id' => $cspRentalEquip->id,
            'name' => $cspRentalEquip->name,
            'unit' => $cspRentalEquip->unit,
            'quantity' => 5,
            'unit_price' => 8000,
            'notes' => 'CSP資機材行',
            'display_order' => 10,
        ]);
        RentalOrderLine::create([
            'rental_order_id' => $cspRentalOrder->id,
            'line_type' => 'expense',
            'equipment_id' => null,
            'name' => '運搬費',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => 12000,
            'notes' => 'CSP諸経費行',
            'display_order' => 20,
        ]);
        RentalOrderLine::create([
            'rental_order_id' => $cspRentalOrder->id,
            'line_type' => 'discount',
            'equipment_id' => null,
            'name' => '特別値引き',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => -2000,
            'notes' => 'CSP値引き行',
            'display_order' => 30,
        ]);
        GozaFeeMaster::factory()->create(['booth_category' => 'general']);
        $cspRentalItem = GozaItem::factory()->create();
        $cspConsumableItem = GozaItem::factory()->create([
            'item_role' => 'consumable',
            'name' => '追加ゴミ袋（45L）',
            'unit_price' => 100,
            'unit_pack_size' => 1,
            'unit_label' => '枚',
        ]);
        $cspGozaApp = GozaApplication::factory()->create([
            'festival_edition_id' => $edition->id,
            'vendor_id' => $vendor->id,
            'status' => 'approved',
        ]);
        $cspGozaApp->lines()->create([
            'booth_category' => 'general',
            'booth_units' => 1.0,
            'unit_fee' => 5000,
            'subtotal_fee' => 5000,
        ]);
        $cspGozaApp->equipments()->create([
            'goza_item_id' => $cspRentalItem->id,
            'requested_qty' => 2,
            'unit_price' => 500,
            'unit_pack_size' => 1,
            'unit_label' => '個',
            'subtotal_fee' => 1000,
        ]);
        $otherVendor = Vendor::factory()->create(['name' => 'CSP相手出店者']);
        VendorEvaluation::factory()->create([
            'vendor_id' => $vendor->id,
            'festival_edition_id' => $edition->id,
        ]);
        VendorRelation::factory()->create([
            'vendor_id' => $vendor->id,
            'related_vendor_id' => $otherVendor->id,
        ]);
        GozaDayCheckin::factory()->create([
            'goza_application_id' => $cspGozaApp->id,
        ]);
        GozaDayItemSale::factory()->create([
            'festival_edition_id' => $edition->id,
            'sale_day' => 1,
            'goza_application_id' => $cspGozaApp->id,
            'goza_item_id' => $cspConsumableItem->id,
            'quantity' => 2,
            'unit_price' => 100,
            'subtotal_amount' => 200,
        ]);
        GozaDayItemSale::factory()->create([
            'festival_edition_id' => $edition->id,
            'sale_day' => 2,
            'goza_application_id' => null,
            'goza_item_id' => $cspConsumableItem->id,
            'quantity' => 3,
            'unit_price' => 100,
            'subtotal_amount' => 300,
        ]);
        GozaIncident::factory()->create([
            'festival_edition_id' => $edition->id,
            'incident_day' => 1,
            'goza_application_id' => $cspGozaApp->id,
        ]);
        $boothMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => 'CSP検証ブース',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'participation_days' => ParticipationDay::Day1->value,
            'booth_type' => 'tent',
            'vendor_id' => $vendor->id,
        ]);
        $facilityMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => 'CSP本部設備',
            'category' => BoothFacilityCategory::Headquarters->value,
            'participation_days' => ParticipationDay::Both->value,
            'booth_type' => 'tent',
        ]);
        BoothFacilityMasterEquipment::create([
            'booth_facility_master_id' => $facilityMaster->id,
            'equipment_id' => $cspRentalEquip->id,
            'quantity' => 3,
            'notes' => 'CSP施設備品テスト',
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $boothSiteMap->id,
            'booth_facility_master_id' => $boothMaster->id,
            'code' => 'A01',
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 150.0,
            'pos_y' => 150.0,
            'width' => 25.0,
            'height' => 25.0,
            'show_hygiene_circle' => true,
        ]);

        $inactiveStaff = Staff::factory()->inactive()->create([
            'name' => 'CSP停止中スタッフ',
            'kana' => 'シーエスピーテイシチュウ',
        ]);
        $reissuedStaff = Staff::factory()->reissued(2)->create([
            'name' => 'CSP再発行スタッフ',
            'kana' => 'シーエスピーサイハッコウ',
        ]);

        VisitorMap::factory()->create([
            'festival_edition_id' => $edition->id,
            'title' => 'CSP検証来場者マップ',
        ]);
        EditionPdfSnapshot::factory()->locked()->sensitive()->create([
            'festival_edition_id' => $edition->id,
            'created_by' => $user->id,
            'version_label' => 'CSP検証確定版',
            'notes' => 'CSPループ検証用メモ',
        ]);
        EditionPdfSnapshot::factory()->forBatch('11111111-1111-4111-8111-111111111111')->create([
            'festival_edition_id' => $edition->id,
            'created_by' => $user->id,
            'version_label' => 'CSP一括検証版',
        ]);

        $routesToTest = [
            route('dashboard'),
            route('manual.index'),
            route('calendar.index'),
            route('pdf-reports.index', ['festival_edition_id' => $edition->id, 'tab' => 'catalog']),
            route('pdf-reports.index', ['festival_edition_id' => $edition->id, 'tab' => 'snapshots']),
            route('schedules.index'),
            route('timetables.index'),
            route('assignments.index', ['festival_edition_id' => $edition->id, 'date' => $timetable->target_date->toDateString()]),
            route('timetable.index', ['timetable_id' => $timetable->id]),
            route('tasks.index'),
            route('tasks.index', ['date' => $timetable->target_date->toDateString()]),
            route('sections.index'),
            route('assignments.index', ['festival_edition_id' => $edition->id, 'tab' => 'planning']),
            route('assignments.index', ['festival_edition_id' => $edition->id, 'tab' => 'checkin']),
            route('assignments.index', ['festival_edition_id' => $edition->id, 'tab' => 'dispatch']),
            route('locations.index'),
            route('site-base-maps.index'),
            route('areas.index'),
            route('booth-facility-masters.index', ['festival_edition_id' => $edition->id]),
            route('equipments.rentals.index', ['festival_edition_id' => $edition->id]),
            route('equipments.rentals.breakdown', ['festival_edition_id' => $edition->id]),
            route('site-maps.index'),
            route('site-maps.editor', $boothSiteMap),
            route('site-maps.editor', $coneSiteMap),
            route('site-maps.editor', $logisticsSiteMap),
            route('staff.index'),
            route('staff.myshift', ['token' => $staff->access_token]),
            route('staff.join'),
            route('users.index'),
            route('presentation.index'),
            route('equipments.index'),
            route('equipments.requirements.index', ['festival_edition_id' => $edition->id]),
            route('organizations.index'),
            route('vendors.index'),
            route('festival-editions.index'),
            route('goza.pricing.index'),
            route('goza.applications.index'),
            route('goza.applications.import'),
            route('goza.checkin.index', ['festival_edition_id' => $edition->id]),
            route('goza.incidents.index', ['festival_edition_id' => $edition->id]),
            route('goza.settlement.index'),
        ];

        foreach ($routesToTest as $url) {
            $response = $this->actingAs($user)->get($url);
            $response->assertStatus(200);

            $content = $response->getContent();

            // <script> (src属性またはnonce属性のない未保護インラインスクリプト) が含まれていないこと
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $content, "Route {$url} has un-nonced inline script tags");

            // インラインイベントハンドラ (onclick, onchange, onload等) が含まれていないこと
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $content, "Route {$url} has inline event handler");

            // インラインスタイル (style="...") が含まれていないこと
            $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $content, "Route {$url} has inline style attribute");

            // javascript: 疑似プロトコルが含まれていないこと
            $this->assertDoesNotMatchRegularExpression('/href=["\']javascript:/i', $content, "Route {$url} has javascript: pseudo protocol");
        }

        // セルフ登録完了画面（セッション保持時）のCSP検証
        $completedResponse = $this->withSession(['registered_staff_id' => $staff->id])->get(route('staff.join.completed'));
        $completedResponse->assertStatus(200);
        $completedContent = $completedResponse->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $completedContent);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $completedContent);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $completedContent);
    }

    /**
     * マイシフト画面がすべての状態（チェックイン前後・班長コンソール・タスク配置時）においてCSPに完全準拠していること
     */
    public function test_myshift_page_strictly_complies_with_csp_under_all_states(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => now()->year]);
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'target_date' => now()->format('Y-m-d'),
        ]);

        $leadStaff = Staff::factory()->create([
            'name' => '班長 スタッフ',
            'is_active' => true,
        ]);

        $leadMaster = Section::factory()->create([
            'name' => '設営第一班',
        ]);
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $leadMaster->id,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $leadStaff->id,
            'role' => SectionStaffRole::Leader->value,
        ]);

        $group = TaskGroup::factory()->create(['section_id' => $leadMaster->id]);
        $task = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '本部テント設営',
            'start_at' => now()->subMinute()->format('Y-m-d H:i:s'),
            'end_at' => now()->addHour()->format('Y-m-d H:i:s'),
            'content' => 'テントフレーム組み立ておよびウェイト固定。',
        ]);

        SectionRequest::create([
            'festival_edition_id' => $edition->id,
            'section_id' => $leadMaster->id,
            'target_date' => now()->toDateString(),
            'requested_by_staff_id' => $leadStaff->id,
            'request_type' => 'staffing',
            'requested_count' => 2,
            'status' => 'pending',
            'reason' => '急遽人員が必要',
        ]);

        $response = $this->get(route('staff.myshift', ['token' => $leadStaff->access_token]));
        $response->assertStatus(200);

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[a-zA-Z0-9_\-]+'/", $csp);

        $content = $response->getContent();

        // CSP違反要素の不在検証
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/href=["\']javascript:/i', $content);

        // connect-src 'self' 遵守のため、非同期フォーム・リンク属性がルート相対パスであること
        $this->assertStringContainsString('action="/my/shift/', $content);
        $this->assertStringNotContainsString('action="http://', $content);
        $this->assertStringNotContainsString('action="https://', $content);
    }

    /**
     * 運行日前の閲覧専用モード時におけるマイシフト画面もCSPに準拠していること
     */
    public function test_myshift_read_only_before_operation_day_complies_with_csp(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => now()->addDays(5)->year]);
        $futureTimetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'target_date' => now()->addDays(5)->format('Y-m-d'),
        ]);

        $leadStaff = Staff::factory()->create([
            'is_active' => true,
        ]);

        $futureMaster = Section::factory()->create();
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $futureMaster->id,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $leadStaff->id,
            'role' => SectionStaffRole::Leader->value,
        ]);

        $futureGroup = TaskGroup::factory()->create(['section_id' => $futureMaster->id]);
        Task::factory()->create([
            'task_group_id' => $futureGroup->id,
            'start_at' => $futureTimetable->target_date->format('Y-m-d').' 09:00:00',
            'end_at' => $futureTimetable->target_date->format('Y-m-d').' 10:00:00',
        ]);

        $response = $this->get(route('staff.myshift', ['token' => $leadStaff->access_token]));
        $response->assertStatus(200);
        $response->assertSee('id="readOnlyHeaderBadge"', false);
        $response->assertSee('id="myshiftReadOnlyBanner"', false);

        $content = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/href=["\']javascript:/i', $content);
    }
}
