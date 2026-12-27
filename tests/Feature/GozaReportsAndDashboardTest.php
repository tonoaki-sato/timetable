<?php

namespace Tests\Feature;

use App\Actions\Goza\DownloadGozaEquipmentHandoverSheetPdfAction;
use App\Actions\Goza\DownloadGozaExtraBagSalesSheetPdfAction;
use App\Actions\Goza\DownloadGozaHealthCenterPdfAction;
use App\Actions\Goza\DownloadGozaPermitsPdfAction;
use App\Actions\Goza\DownloadGozaReceptionLedgerPdfAction;
use App\Actions\Goza\DownloadGozaSetupPatrolSheetPdfAction;
use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\Goza\GozaItemRole;
use App\Enums\ParticipationDay;
use App\Enums\Vendor\VendorEvaluationGrade;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayItemSale;
use App\Models\GozaItem;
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

        $tarpRental = GozaItem::factory()->create([
            'item_role' => GozaItemRole::TarpTent->value,
            'name' => 'タープ',
            'unit_pack_size' => 1,
        ]);

        // CSVインジェクション検証用の危険文字列を含む出店者
        $vendor = Vendor::factory()->create([
            'name' => '=CMD|やきそば商店',
            'contact_person' => '宿場 太郎',
            'contact' => '090-1234-5678',
        ]);

        $app = GozaApplication::factory()->withHygieneProfile([
            'food_hygiene_type' => GozaFoodHygieneType::OnsiteCooking->value,
            'food_manager_name' => '食品 責任者',
            'food_manager_phone' => '080-9999-0000',
            'cooking_process_notes' => '鉄板加熱調理',
            'fire_usage_type' => GozaFireUsageType::Fire->value,
            'heating_equipment_details' => 'LPガスコンロ2口',
            'needs_three_side_screen' => true,
        ])->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendor->id,
            'application_code' => 'GZ-2026-101',
            'status' => GozaApplicationStatus::Approved->value,
            'items_summary' => 'やきそば',
            'total_fee' => 14000,
        ]);
        $app->lines()->create([
            'booth_category' => 'food_onsite_cooking',
            'booth_units' => 1.0,
            'unit_fee' => 12000,
            'subtotal_fee' => 12000,
        ]);
        $app->equipments()->create([
            'goza_item_id' => $tarpRental->id,
            'requested_qty' => 2,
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
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $m1->id,
            'code' => 'A01',
            'pos_x' => 100.0,
            'pos_y' => 100.0,
        ]);

        GozaDayCheckin::create([
            'goza_application_id' => $app->id,
            'day1_attendance_status' => GozaAttendanceStatus::CheckedIn->value,
            'day2_attendance_status' => GozaAttendanceStatus::Expected->value,
            'payment_completed' => true,
            'collected_amount' => 14000,
            'collected_day' => 1,
        ]);

        $bag45 = GozaItem::factory()->create([
            'item_role' => GozaItemRole::Consumable->value,
            'name' => '追加ゴミ袋（45L）',
            'unit_price' => 100,
            'unit_pack_size' => 1,
            'unit_label' => '枚',
        ]);
        GozaDayItemSale::create([
            'festival_edition_id' => $this->edition->id,
            'sale_day' => 1,
            'goza_application_id' => $app->id,
            'goza_item_id' => $bag45->id,
            'quantity' => 1,
            'unit_price' => 100,
            'subtotal_amount' => 100,
        ]);
        GozaDayItemSale::create([
            'festival_edition_id' => $this->edition->id,
            'sale_day' => 2,
            'goza_application_id' => null,
            'goza_item_id' => $bag45->id,
            'quantity' => 3,
            'unit_price' => 100,
            'subtotal_amount' => 300,
            'notes' => '店舗未指定まとめテスト',
        ]);

        VendorEvaluation::create([
            'vendor_id' => $vendor->id,
            'festival_edition_id' => $this->edition->id,
            'grade' => VendorEvaluationGrade::Good->value,
            'issue_tags' => ['模範出店'],
            'notes' => '=HYPERLINK("http://bad","eval")',
        ]);
    }

    public function test_all_six_goza_pdfs_generate_valid_pdf_with_preserved_page_margins(): void
    {
        $query = ['festival_edition_id' => $this->edition->id];
        $routes = [
            route('goza.reports.permits-pdf', $query),
            route('goza.reports.health-center-pdf', $query),
            route('goza.reports.reception-ledger-pdf', $query),
            route('goza.reports.equipment-handover-pdf', $query),
            route('goza.reports.setup-patrol-pdf', $query),
            route('goza.reports.extra-bag-sales-pdf', $query),
        ];

        foreach ($routes as $url) {
            $res = $this->actingAs($this->admin)->get($url);
            $res->assertStatus(200);
            $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF-', (string) $res->getContent());
        }

        $handoverDompdf = app(DownloadGozaEquipmentHandoverSheetPdfAction::class)->renderDompdf($this->edition, true);
        $setupPatrolDompdf = app(DownloadGozaSetupPatrolSheetPdfAction::class)->renderDompdf($this->edition);
        $extraBagDompdf = app(DownloadGozaExtraBagSalesSheetPdfAction::class)->renderDompdf($this->edition);

        // DomPDF ページ余白が 0 にリセットされていないことを全6テンプレート検証
        $dompdfs = [
            app(DownloadGozaPermitsPdfAction::class)->renderDompdf($this->edition),
            app(DownloadGozaHealthCenterPdfAction::class)->renderDompdf($this->edition, true),
            app(DownloadGozaReceptionLedgerPdfAction::class)->renderDompdf($this->edition, true),
            $handoverDompdf,
            $setupPatrolDompdf,
            $extraBagDompdf,
        ];

        foreach ($dompdfs as $dompdf) {
            $pageStyles = $dompdf->getCss()->get_page_styles();
            $this->assertGreaterThan(0, (float) $pageStyles['base']->margin_top);
        }

        // ③ 設営確認巡回チェックシートが A4 横向きで描画されること
        $this->assertGreaterThan(
            $setupPatrolDompdf->getCanvas()->get_height(),
            $setupPatrolDompdf->getCanvas()->get_width(),
        );

        // ② 備品貸出・返却チェックシートで半角数字と後続和文のベースライン Y 座標が一致すること
        $handoverStreams = '';
        foreach ($handoverDompdf->getCanvas()->get_cpdf()->objects as $obj) {
            if (($obj['t'] ?? '') === 'contents' && isset($obj['c'])) {
                $handoverStreams .= "\n".$obj['c'];
            }
        }
        $runCount = preg_match_all(
            '/BT\s+([\d.]+)\s+([\d.]+)\s+Td\s+\/F\d+\s+[\d.]+\s+Tf\s+\[\((.*?)\)\]\s+TJ\s+ET/s',
            $handoverStreams,
            $runs,
            PREG_SET_ORDER,
        );
        $this->assertGreaterThan(0, $runCount);
        $alignedDigitPairs = 0;
        for ($i = 0; $i < count($runs) - 1; $i++) {
            if ($runs[$i][3] === '2') {
                $this->assertEqualsWithDelta((float) $runs[$i][2], (float) $runs[$i + 1][2], 0.01);
                $alignedDigitPairs++;
            }
        }
        $this->assertGreaterThanOrEqual(4, $alignedDigitPairs);

        // ④ 追加ゴミ袋シートが1ページに収まり、consumable マスター品目・単価が渡ること
        $this->assertSame(1, $extraBagDompdf->getCanvas()->get_page_count());
        $extraBagData = app(DownloadGozaExtraBagSalesSheetPdfAction::class)->buildViewData($this->edition);
        $this->assertSame('追加ゴミ袋（45L）', $extraBagData['consumableItems']->first()?->name);
        $this->assertSame(100, (int) $extraBagData['consumableItems']->first()?->unit_price);
        $this->assertSame(20, $extraBagData['blankRowCount']);

        // ② 備品貸出・返却シートに1日目・2日目セクションが含まれ、各日の合計が正しいこと
        $handoverData = app(DownloadGozaEquipmentHandoverSheetPdfAction::class)->buildViewData($this->edition, true);
        $this->assertCount(2, $handoverData['daySections']);
        $this->assertCount(1, $handoverData['daySections'][0]['rows']);
        $this->assertSame(2, $handoverData['daySections'][0]['item_totals'][0]['requested_qty_total']);
        $this->assertCount(1, $handoverData['daySections'][1]['rows']);
        $this->assertSame(2, $handoverData['daySections'][1]['item_totals'][0]['requested_qty_total']);
    }

    public function test_reception_and_settlement_csvs_sanitize_formula_injection_and_mask_viewer_pii(): void
    {
        // Admin 用 CSV
        $adminReceptionCsv = $this->actingAs($this->admin)
            ->get(route('goza.reports.reception-ledger-csv', ['festival_edition_id' => $this->edition->id]));
        $adminReceptionCsv->assertStatus(200);
        $adminCsvBody = $adminReceptionCsv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $adminCsvBody);
        $this->assertStringContainsString("'=CMD|やきそば商店", $adminCsvBody);
        $this->assertStringContainsString('090-1234-5678', $adminCsvBody);
        $this->assertStringContainsString('1日目出欠', $adminCsvBody);
        $this->assertStringContainsString('2日目出欠', $adminCsvBody);

        // Viewer 用 CSV では連絡先がマスクされること
        $viewerReceptionCsv = $this->actingAs($this->viewer)
            ->get(route('goza.reports.reception-ledger-csv', ['festival_edition_id' => $this->edition->id]));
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
        $this->assertStringContainsString('店舗未指定（日計まとめ）当日販売', $settlementBody);
        $this->assertStringContainsString('インシデント件数', $settlementBody);
        $this->assertStringContainsString('確定評価ランク', $settlementBody);
        $this->assertStringNotContainsString('備品未返却数', $settlementBody);

        // Viewer 用 事後収支画面・CSV では評価・タグ・メモ・インシデント詳細が除外されること
        $viewerSettlementRes = $this->actingAs($this->viewer)
            ->get(route('goza.settlement.index', ['festival_edition_id' => $this->edition->id]));
        $viewerSettlementRes->assertOk()
            ->assertDontSee('インシデント・事象')
            ->assertDontSee('年度評価ランク')
            ->assertDontSee('悪い点タグ・評価メモ')
            ->assertDontSee('=HYPERLINK(');

        $viewerSettlementCsv = $this->actingAs($this->viewer)
            ->get(route('goza.settlement.export-csv', ['festival_edition_id' => $this->edition->id]));
        $viewerSettlementCsv->assertOk();
        $viewerSettlementBody = $viewerSettlementCsv->streamedContent();
        $this->assertStringContainsString("'=CMD|やきそば商店", $viewerSettlementBody);
        $this->assertStringNotContainsString('インシデント件数', $viewerSettlementBody);
        $this->assertStringNotContainsString('確定評価ランク', $viewerSettlementBody);
        $this->assertStringNotContainsString('悪い点タグ', $viewerSettlementBody);
        $this->assertStringNotContainsString('評価・振り返りメモ', $viewerSettlementBody);
        $this->assertStringNotContainsString('=HYPERLINK(', $viewerSettlementBody);
    }

    public function test_dashboard_renders_goza_operations_card_cleanly(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('ござ市 募集・審査・精算状況');
        $response->assertSee('2');
        $response->assertDontSee('レンタル発注:');
        $response->assertDontSee('消火器最大');
        $this->assertStringNotContainsString('rose-', $response->getContent());
        $response->assertDontSee('不足 1品目');
        $response->assertDontSee('要購入');
    }

    public function test_health_center_pdf_excludes_non_food_applications(): void
    {
        $area = Area::firstOrFail();
        $nonFoodVendor = Vendor::factory()->create(['name' => '雑貨工房テスト']);
        $nonFoodApp = GozaApplication::factory()->withHygieneProfile([
            'food_hygiene_type' => GozaFoodHygieneType::None->value,
        ])->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $nonFoodVendor->id,
            'application_code' => 'GZ-2026-103',
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $nonFoodApp->lines()->create([
            'booth_category' => 'general_goods',
            'booth_units' => 1.0,
            'unit_fee' => 5000,
            'subtotal_fee' => 5000,
        ]);

        $m2 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $area->id,
            'vendor_id' => $nonFoodVendor->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $m2->id,
            'code' => 'A02',
            'pos_x' => 120.0,
            'pos_y' => 100.0,
        ]);

        $viewData = app(DownloadGozaHealthCenterPdfAction::class)->buildViewData($this->edition, true);
        $codes = collect($viewData['foodItems'])->pluck('code')->all();

        $this->assertContains('A01', $codes);
        $this->assertNotContains('A02', $codes);
    }

    public function test_two_day_pdf_sections_filter_booths_by_participation_day_and_permits_show_labels(): void
    {
        $area = Area::firstOrFail();
        $vD1 = Vendor::factory()->create(['name' => '1日限定店']);
        $appD1 = GozaApplication::factory()->withHygieneProfile([
            'food_hygiene_type' => GozaFoodHygieneType::Prepackaged->value,
        ])->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vD1->id,
            'application_code' => 'GZ-2026-D1',
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $mD1 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $area->id,
            'vendor_id' => $vD1->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Day1->value,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $mD1->id,
            'code' => 'A11',
            'pos_x' => 140.0,
            'pos_y' => 100.0,
        ]);

        $vD2 = Vendor::factory()->create(['name' => '2日限定店']);
        $appD2 = GozaApplication::factory()->withHygieneProfile([
            'food_hygiene_type' => GozaFoodHygieneType::Prepackaged->value,
        ])->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vD2->id,
            'application_code' => 'GZ-2026-D2',
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $mD2 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $area->id,
            'vendor_id' => $vD2->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Day2->value,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $mD2->id,
            'code' => 'A12',
            'pos_x' => 160.0,
            'pos_y' => 100.0,
        ]);

        // 設営確認巡回PDFの1日目/2日目セクションで参加日フィルタが効いていること
        $patrolData = app(DownloadGozaSetupPatrolSheetPdfAction::class)->buildViewData($this->edition);
        $day1Codes = collect($patrolData['daySections'][0]['rows'])->pluck('primaryCode')->all();
        $day2Codes = collect($patrolData['daySections'][1]['rows'])->pluck('primaryCode')->all();
        $this->assertContains('A01', $day1Codes);
        $this->assertContains('A11', $day1Codes);
        $this->assertNotContains('A12', $day1Codes);
        $this->assertContains('A01', $day2Codes);
        $this->assertContains('A12', $day2Codes);
        $this->assertNotContains('A11', $day2Codes);

        // 出店許可証・保健所食品明細PDFは全確定店舗を1PDFに含め、出店日ラベルを付すこと
        $permitRows = collect(app(DownloadGozaPermitsPdfAction::class)->buildViewData($this->edition)['permitRows'])->keyBy('code');
        $this->assertSame('両日', $permitRows->get('A01')['participation_label']);
        $this->assertSame('1日目のみ', $permitRows->get('A11')['participation_label']);
        $this->assertSame('2日目のみ', $permitRows->get('A12')['participation_label']);

        $healthItems = collect(app(DownloadGozaHealthCenterPdfAction::class)->buildViewData($this->edition, true)['foodItems'])->keyBy('code');
        $this->assertSame('両日', $healthItems->get('A01')['participation_label']);
        $this->assertSame('1日目', $healthItems->get('A11')['participation_label']);
        $this->assertSame('2日目', $healthItems->get('A12')['participation_label']);
    }

    public function test_timetable_show_displays_two_group_goza_checksheet_hub(): void
    {
        $query = ['festival_edition_id' => $this->edition->id];
        $response = $this->actingAs($this->admin)->get(route('timetables.show', $this->timetable));
        $response->assertOk();
        $response->assertSee('当日現場チェックシート PDF（4種・開催回次統合）');
        $response->assertSee('提出帳票・データ出力');
        $response->assertSee('③ 設営確認巡回シート (両日・A4横)');
        $response->assertSee(route('goza.reports.reception-ledger-pdf', $query), false);
        $response->assertSee(route('goza.reports.equipment-handover-pdf', $query), false);
        $response->assertSee(route('goza.reports.setup-patrol-pdf', $query), false);
        $response->assertSee(route('goza.reports.extra-bag-sales-pdf', $query), false);
    }
}
