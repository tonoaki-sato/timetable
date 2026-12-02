<?php

namespace Tests\Feature;

use App\Actions\Goza\DownloadGozaFireDepartmentPdfAction;
use App\Actions\Goza\DownloadGozaHealthCenterPdfAction;
use App\Actions\Goza\DownloadGozaPermitsPdfAction;
use App\Actions\Goza\DownloadGozaReceptionLedgerPdfAction;
use App\Enums\BoothCategory;
use App\Enums\BoothType;
use App\Enums\EquipmentCategory;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaEvaluationGrade;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\LayoutItemStatus;
use App\Enums\LayoutItemType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaExtinguisherAllocation;
use App\Models\GozaRentalItem;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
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

        $map = LayoutMap::create(['timetable_id' => $this->timetable->id, 'name' => '配置図']);
        $area = LayoutArea::create(['name' => 'A列', 'display_order' => 10, 'is_active' => true]);

        $tarpEquip = Equipment::factory()->committee()->create([
            'category' => EquipmentCategory::GozaTarpTent->value,
        ]);
        $tarpRental = GozaRentalItem::factory()->create([
            'equipment_id' => $tarpEquip->id,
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

        $ext = GozaExtinguisherAllocation::factory()->create([
            'timetable_id' => $this->timetable->id,
            'extinguisher_code' => 'EX-01',
        ]);

        LayoutItem::create([
            'layout_map_id' => $map->id,
            'layout_area_id' => $area->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A01',
            'vendor_id' => $vendor->id,
            'goza_application_id' => $app->id,
            'extinguisher_allocation_id' => $ext->id,
            'status' => LayoutItemStatus::Confirmed,
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'fire_usage_type' => GozaFireUsageType::Fire->value,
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

    public function test_all_four_goza_pdfs_generate_valid_pdf_with_preserved_page_margins(): void
    {
        $routes = [
            route('timetables.goza.reports.permits-pdf', $this->timetable),
            route('timetables.goza.reports.health-center-pdf', $this->timetable),
            route('timetables.goza.reports.fire-department-pdf', $this->timetable),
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
            app(DownloadGozaFireDepartmentPdfAction::class)->renderDompdf($this->timetable),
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
        $response->assertSee('1本');
        $this->assertStringNotContainsString('rose-', $response->getContent());
        $response->assertDontSee('不足 1品目');
        $response->assertDontSee('要購入');
    }

    public function test_health_center_pdf_excludes_general_goods_booths_of_mixed_applications(): void
    {
        $map = LayoutMap::where('timetable_id', $this->timetable->id)->firstOrFail();
        $area = LayoutArea::firstOrFail();
        $app = GozaApplication::firstOrFail();

        LayoutItem::create([
            'layout_map_id' => $map->id,
            'layout_area_id' => $area->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A02',
            'vendor_id' => $app->vendor_id,
            'goza_application_id' => $app->id,
            'status' => LayoutItemStatus::Confirmed,
            'category' => BoothCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
        ]);

        $viewData = app(DownloadGozaHealthCenterPdfAction::class)->buildViewData($this->timetable, true);
        $codes = collect($viewData['foodItems'])->pluck('code')->all();

        $this->assertContains('A01', $codes);
        $this->assertNotContains('A02', $codes);
    }
}
