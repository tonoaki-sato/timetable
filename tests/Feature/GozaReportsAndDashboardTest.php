<?php

namespace Tests\Feature;

use App\Actions\Goza\DownloadGozaHealthCenterPdfAction;
use App\Actions\Goza\DownloadGozaPermitsPdfAction;
use App\Actions\Goza\DownloadGozaReceptionLedgerPdfAction;
use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaEvaluationGrade;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\Goza\GozaRentalItemRole;
use App\Enums\ParticipationDay;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaRentalItem;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorEvaluation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GozaReportsAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $viewer;

    protected FestivalEdition $edition;

    protected Timetable $timetable;

    protected SiteMap $siteMap;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->edition = FestivalEdition::factory()->create(['year' => 2026, 'name' => '第2026回ござ市', 'status' => 'open']);
        $this->timetable = Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'name' => '本祭1日目',
            'target_date' => '2026-10-17',
        ]);

        $area = Area::create(['name' => 'A列', 'display_order' => 10, 'is_active' => true]);
        $baseMap = SiteBaseMap::factory()->asDefault()->create();
        $this->siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $baseMap->id,
        ]);

        $tarpEquip = Equipment::factory()->committee()->create();
        $tarpRental = GozaRentalItem::factory()->create([
            'equipment_id' => $tarpEquip->id,
            'item_role' => GozaRentalItemRole::TarpTent->value,
            'name' => 'タープ',
            'unit_pack_size' => 1,
        ]);

        // CSVインジェクション検証用の危険文字列を含む出店者
        $vendor = Vendor::factory()->create([
            'name' => '=CMD|やきそば商店',
            'contact_person' => '宿場 太郎',
            'contact' => '090-1234-5678',
        ]);

        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendor->id,
            'application_code' => 'GZ-2026-101',
            'status' => GozaApplicationStatus::Approved->value,
            'food_hygiene_type' => GozaFoodHygieneType::OnsiteCooking->value,
            'food_manager_name' => '食品 責任者',
            'food_manager_phone' => '080-9999-0000',
            'cooking_process_notes' => '鉄板加熱調理',
            'items_summary' => 'やきそば',
            'fire_usage_type' => GozaFireUsageType::Fire->value,
            'heating_equipment_details' => 'LPガスコンロ2口',
            'needs_three_side_screen' => true,
            'total_fee' => 14000,
        ]);
        $app->lines()->create([
            'booth_category' => 'food_onsite_cooking',
            'booth_units' => 1.0,
            'unit_fee' => 12000,
            'subtotal_fee' => 12000,
        ]);
        $app->equipments()->create([
            'goza_rental_item_id' => $tarpRental->id,
            'requested_qty' => 2, // 在庫1に対し不足1
            'unit_price' => 2000,
            'unit_pack_size' => 1,
            'unit_label' => '張',
            'subtotal_fee' => 4000,
        ]);

        $m1 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $area->id,
            'vendor_id' => $vendor->id,
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        $m1->gozaBoothAssignment()->create([
            'goza_application_id' => $app->id,
            'booth_units' => 1.0,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $m1->id,
            'code' => 'A01',
            'pos_x' => 100.0,
            'pos_y' => 100.0,
        ]);

        GozaDayCheckin::create([
            'goza_application_id' => $app->id,
            'timetable_id' => $this->timetable->id,
            'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
            'payment_completed' => true,
            'collected_amount' => 14000,
            'extra_bag_sales_amount' => 100,
        ]);

        VendorEvaluation::create([
            'vendor_id' => $vendor->id,
            'festival_edition_id' => $this->edition->id,
            'grade' => GozaEvaluationGrade::Good->value,
            'issue_tags' => ['模範出店'],
            'notes' => '=HYPERLINK("http://bad","eval")',
        ]);
    }

    public function test_all_three_goza_pdfs_generate_valid_pdf_with_preserved_page_margins(): void
    {
        $routes = [
            route('timetables.goza.reports.permits-pdf', $this->timetable),
            route('timetables.goza.reports.health-center-pdf', $this->timetable),
            route('timetables.goza.reports.reception-ledger-pdf', $this->timetable),
        ];

        foreach ($routes as $url) {
            $res = $this->actingAs($this->admin)->get($url);
            $res->assertStatus(200);
            $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF-', (string) $res->getContent());
        }

        // DomPDF ページ余白が 0 にリセットされていないことを全テンプレート検証
        $dompdfs = [
            app(DownloadGozaPermitsPdfAction::class)->renderDompdf($this->timetable),
            app(DownloadGozaHealthCenterPdfAction::class)->renderDompdf($this->timetable, true),
            app(DownloadGozaReceptionLedgerPdfAction::class)->renderDompdf($this->timetable, true),
        ];

        foreach ($dompdfs as $dompdf) {
            $pageStyles = $dompdf->getCss()->get_page_styles();
            $this->assertGreaterThan(0, (float) $pageStyles['base']->margin_top);
        }
    }

    public function test_reception_and_settlement_csvs_sanitize_formula_injection_and_mask_viewer_pii(): void
    {
        // Admin 用 CSV
        $adminReceptionCsv = $this->actingAs($this->admin)
            ->get(route('timetables.goza.reports.reception-ledger-csv', $this->timetable));
        $adminReceptionCsv->assertStatus(200);
        $adminCsvBody = $adminReceptionCsv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $adminCsvBody);
        $this->assertStringContainsString("'=CMD|やきそば商店", $adminCsvBody);
        $this->assertStringContainsString('090-1234-5678', $adminCsvBody);

        // Viewer 用 CSV では連絡先がマスクされること
        $viewerReceptionCsv = $this->actingAs($this->viewer)
            ->get(route('timetables.goza.reports.reception-ledger-csv', $this->timetable));
        $viewerReceptionCsv->assertStatus(200);
        $viewerCsvBody = $viewerReceptionCsv->streamedContent();
        $this->assertStringNotContainsString('090-1234-5678', $viewerCsvBody);
        $this->assertStringContainsString('非公開', $viewerCsvBody);

        // 事後収支 CSV
        $settlementCsv = $this->actingAs($this->admin)
            ->get(route('goza.settlement.export-csv', ['festival_edition_id' => $this->edition->id]));
        $settlementCsv->assertStatus(200);
        $settlementBody = $settlementCsv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $settlementBody);
        $this->assertStringContainsString("'=CMD|やきそば商店", $settlementBody);
        $this->assertStringContainsString("'=HYPERLINK(", $settlementBody);
    }

    public function test_dashboard_renders_goza_operations_card_cleanly(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('ござ市 募集・出店・資機材状況');
        $response->assertSee('2');
        $response->assertSee('レンタル発注:');
        $response->assertDontSee('消火器最大');
        $this->assertStringNotContainsString('rose-', $response->getContent());
        $response->assertDontSee('不足 1品目');
        $response->assertDontSee('要購入');
    }

    public function test_health_center_pdf_excludes_general_goods_booths_of_mixed_applications(): void
    {
        $area = Area::firstOrFail();
        $app = GozaApplication::firstOrFail();

        $m2 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $area->id,
            'vendor_id' => $app->vendor_id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
        ]);
        $m2->gozaBoothAssignment()->create([
            'goza_application_id' => $app->id,
            'booth_units' => 1.0,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $m2->id,
            'code' => 'A02',
            'pos_x' => 120.0,
            'pos_y' => 100.0,
        ]);

        $viewData = app(DownloadGozaHealthCenterPdfAction::class)->buildViewData($this->timetable, true);
        $codes = collect($viewData['foodItems'])->pluck('code')->all();

        $this->assertContains('A01', $codes);
        $this->assertNotContains('A02', $codes);
    }

    public function test_pdfs_filter_booths_by_participation_day(): void
    {
        $area = Area::firstOrFail();
        $app = GozaApplication::firstOrFail();
        $day2 = Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'target_date' => '2026-10-18',
        ]);

        $day1Only = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $area->id,
            'vendor_id' => $app->vendor_id,
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Day1->value,
        ]);
        $day1Only->gozaBoothAssignment()->create(['goza_application_id' => $app->id, 'booth_units' => 1.0]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $day1Only->id,
            'code' => 'A11',
            'pos_x' => 140.0,
            'pos_y' => 100.0,
        ]);

        $day2Only = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $area->id,
            'vendor_id' => $app->vendor_id,
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Day2->value,
        ]);
        $day2Only->gozaBoothAssignment()->create(['goza_application_id' => $app->id, 'booth_units' => 1.0]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $day2Only->id,
            'code' => 'A12',
            'pos_x' => 160.0,
            'pos_y' => 100.0,
        ]);

        $healthDay1 = collect(app(DownloadGozaHealthCenterPdfAction::class)->buildViewData($this->timetable, true)['foodItems'])->pluck('code')->all();
        $healthDay2 = collect(app(DownloadGozaHealthCenterPdfAction::class)->buildViewData($day2, true)['foodItems'])->pluck('code')->all();
        $this->assertContains('A01', $healthDay1);
        $this->assertContains('A11', $healthDay1);
        $this->assertNotContains('A12', $healthDay1);
        $this->assertContains('A01', $healthDay2);
        $this->assertContains('A12', $healthDay2);
        $this->assertNotContains('A11', $healthDay2);

        $permitsDay1 = collect(app(DownloadGozaPermitsPdfAction::class)->buildViewData($this->timetable)['boothItems'])
            ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
            ->all();
        $permitsDay2 = collect(app(DownloadGozaPermitsPdfAction::class)->buildViewData($day2)['boothItems'])
            ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
            ->all();
        $this->assertContains('A01', $permitsDay1);
        $this->assertContains('A11', $permitsDay1);
        $this->assertNotContains('A12', $permitsDay1);
        $this->assertContains('A01', $permitsDay2);
        $this->assertContains('A12', $permitsDay2);
        $this->assertNotContains('A11', $permitsDay2);
    }
}
