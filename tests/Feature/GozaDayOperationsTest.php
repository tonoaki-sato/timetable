<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaRentalItemRole;
use App\Enums\ParticipationDay;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayItemSale;
use App\Models\GozaRentalItem;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GozaDayOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $viewer;

    protected FestivalEdition $edition;

    protected Timetable $day1;

    protected Timetable $day2;

    protected SiteMap $siteMap;

    protected Area $area;

    protected GozaApplication $appNormal;

    protected GozaApplication $appUnplaced;

    protected GozaRentalItem $tarpRental;

    protected GozaRentalItem $bag45;

    protected GozaRentalItem $bag70;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->edition = FestivalEdition::factory()->create(['year' => 2026, 'name' => '第2026回', 'status' => 'open']);
        $this->day1 = Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'name' => '本祭1日目',
            'target_date' => '2026-10-17',
        ]);
        $this->day2 = Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'name' => '本祭2日目',
            'target_date' => '2026-10-18',
        ]);

        $this->area = Area::create(['name' => 'A列', 'display_order' => 10, 'is_active' => true]);
        $baseMap = SiteBaseMap::factory()->asDefault()->create();
        $this->siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $baseMap->id,
        ]);

        $this->tarpRental = GozaRentalItem::factory()->create([
            'item_role' => GozaRentalItemRole::TarpTent->value,
            'name' => 'タープテント',
            'unit_price' => 5000,
            'unit_pack_size' => 1,
            'unit_label' => '張',
        ]);
        $this->bag45 = GozaRentalItem::factory()->create([
            'item_role' => GozaRentalItemRole::Consumable->value,
            'name' => '追加ゴミ袋（45L）',
            'unit_price' => 100,
            'unit_pack_size' => 1,
            'unit_label' => '枚',
        ]);
        $this->bag70 = GozaRentalItem::factory()->create([
            'item_role' => GozaRentalItemRole::Consumable->value,
            'name' => '追加ゴミ袋（70L）',
            'unit_price' => 150,
            'unit_pack_size' => 1,
            'unit_label' => '枚',
        ]);

        $vendorNormal = Vendor::factory()->create(['name' => '通常テスト商店', 'name_kana' => 'ツウジョウテストショウテン']);
        $this->appNormal = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorNormal->id,
            'application_code' => 'GZ-2026-001',
            'status' => GozaApplicationStatus::Approved->value,
            'booth_fee_subtotal' => 9000,
            'rental_fee_subtotal' => 5000,
            'total_fee' => 14000,
            'needs_three_side_screen' => true,
        ]);
        $this->appNormal->equipments()->create([
            'goza_rental_item_id' => $this->tarpRental->id,
            'requested_qty' => 1,
            'bundled_qty' => 0,
            'unit_price' => 5000,
            'unit_pack_size' => 1,
            'unit_label' => '張',
            'subtotal_fee' => 5000,
        ]);

        $boothMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'vendor_id' => $vendorNormal->id,
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $boothMaster->id,
            'code' => 'A01',
            'pos_x' => 100.0,
            'pos_y' => 100.0,
        ]);

        $vendorUnplaced = Vendor::factory()->create(['name' => '未配置テスト商店', 'name_kana' => 'ミハイチテストショウテン']);
        $this->appUnplaced = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorUnplaced->id,
            'application_code' => 'GZ-2026-002',
            'status' => GozaApplicationStatus::Approved->value,
            'booth_fee_subtotal' => 5000,
            'rental_fee_subtotal' => 0,
            'total_fee' => 5000,
        ]);
    }

    public function test_checkin_screen_renders_checksheet_hub_bulk_form_detail_modal_and_strict_csp(): void
    {
        GozaDayCheckin::factory()->create([
            'goza_application_id' => $this->appNormal->id,
            'timetable_id' => $this->day1->id,
            'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
            'payment_completed' => true,
            'collected_amount' => 14000,
        ]);
        GozaDayItemSale::factory()->create([
            'timetable_id' => $this->day1->id,
            'goza_application_id' => $this->appNormal->id,
            'goza_rental_item_id' => $this->bag45->id,
            'quantity' => 2,
            'unit_price' => 100,
            'subtotal_amount' => 200,
        ]);

        $response = $this->actingAs($this->admin)->get(route('timetables.goza.checkin.index', $this->day1));
        $response->assertOk();

        $html = (string) $response->getContent();
        $response->assertSee('通常テスト商店');
        $response->assertSee('未配置テスト商店');
        $response->assertSee('id="gozaBulkCheckinForm"', false);
        $response->assertSee('id="gozaReceptionDetailModal"', false);
        $response->assertSee('id="btnBulkFillAttended"', false);
        $response->assertSee('id="btnAddItemSaleRow"', false);
        $response->assertSee(route('timetables.goza.reports.equipment-handover-pdf', $this->day1), false);
        $response->assertSee(route('timetables.goza.reports.setup-patrol-pdf', $this->day1), false);
        $response->assertSee(route('timetables.goza.reports.extra-bag-sales-pdf', $this->day1), false);
        $this->assertMatchesRegularExpression('/goza-checkin(?:-[a-zA-Z0-9_-]+)?\.js/', $html);

        // Strict CSP & rose- 不在確認
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
        $this->assertStringNotContainsString('rose-', $html);
    }

    public function test_bulk_update_saves_checkins_item_sales_and_preserves_price_snapshot(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('timetables.goza.checkin.bulk-update', $this->day1), [
                'records' => [
                    [
                        'goza_application_id' => $this->appNormal->id,
                        'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
                        'payment_completed' => '1',
                        'collected_amount' => 14000,
                        'notes' => '1日目満額受領',
                    ],
                    [
                        'goza_application_id' => $this->appUnplaced->id,
                        'attendance_status' => GozaAttendanceStatus::Cancelled->value,
                        'payment_completed' => '0',
                        'collected_amount' => 0,
                        'notes' => '体調不良のため1日目欠席',
                    ],
                ],
                'item_sales' => [
                    [
                        'goza_application_id' => $this->appNormal->id,
                        'goza_rental_item_id' => $this->bag45->id,
                        'quantity' => 2,
                        'notes' => '午後に2枚販売',
                    ],
                    [
                        'goza_application_id' => '',
                        'goza_rental_item_id' => $this->bag70->id,
                        'quantity' => 1,
                        'notes' => '店名控え忘れ日計分',
                    ],
                ],
            ]);

        $response->assertRedirect(route('timetables.goza.checkin.index', $this->day1));

        $this->assertDatabaseHas('goza_day_checkins', [
            'goza_application_id' => $this->appNormal->id,
            'timetable_id' => $this->day1->id,
            'attendance_status' => 'checked_in',
            'payment_completed' => 1,
            'collected_amount' => 14000,
        ]);
        $this->assertDatabaseHas('goza_day_checkins', [
            'goza_application_id' => $this->appUnplaced->id,
            'timetable_id' => $this->day1->id,
            'attendance_status' => 'cancelled',
            'payment_completed' => 0,
            'collected_amount' => 0,
        ]);

        $saleNormal = GozaDayItemSale::where('timetable_id', $this->day1->id)
            ->where('goza_application_id', $this->appNormal->id)
            ->firstOrFail();
        $this->assertSame(200, $saleNormal->subtotal_amount);

        $saleNull = GozaDayItemSale::where('timetable_id', $this->day1->id)
            ->whereNull('goza_application_id')
            ->firstOrFail();
        $this->assertSame(150, $saleNull->subtotal_amount);

        // マスター単価改定後に同一品目の数量のみ更新した場合、既存単価スナップショットが保護されること
        $this->bag45->update(['unit_price' => 250]);
        $this->actingAs($this->admin)
            ->post(route('timetables.goza.checkin.bulk-update', $this->day1), [
                'records' => [],
                'item_sales' => [
                    [
                        'id' => $saleNormal->id,
                        'goza_application_id' => $this->appNormal->id,
                        'goza_rental_item_id' => $this->bag45->id,
                        'quantity' => 3,
                        'notes' => '1枚追加',
                    ],
                ],
            ])->assertRedirect(route('timetables.goza.checkin.index', $this->day1));

        $saleNormal->refresh();
        $this->assertSame(100, $saleNormal->unit_price);
        $this->assertSame(300, $saleNormal->subtotal_amount);
        // 送信に含めなかった saleNull は同期削除されていること
        $this->assertDatabaseMissing('goza_day_item_sales', ['id' => $saleNull->id]);
    }

    public function test_bulk_update_rejects_non_consumable_item_sales(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('timetables.goza.checkin.bulk-update', $this->day1), [
                'records' => [],
                'item_sales' => [
                    [
                        'goza_application_id' => $this->appNormal->id,
                        'goza_rental_item_id' => $this->tarpRental->id,
                        'quantity' => 1,
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('item_sales.0.goza_rental_item_id');
    }

    public function test_day2_prevents_double_payment_and_allows_first_payment_after_day1_cancel(): void
    {
        // 1日目: appNormal は集金済、appUnplaced はキャンセル未集金
        GozaDayCheckin::factory()->create([
            'goza_application_id' => $this->appNormal->id,
            'timetable_id' => $this->day1->id,
            'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
            'payment_completed' => true,
            'collected_amount' => 14000,
        ]);
        GozaDayCheckin::factory()->create([
            'goza_application_id' => $this->appUnplaced->id,
            'timetable_id' => $this->day1->id,
            'attendance_status' => GozaAttendanceStatus::Cancelled->value,
            'payment_completed' => false,
            'collected_amount' => 0,
        ]);

        $this->actingAs($this->admin)
            ->post(route('timetables.goza.checkin.bulk-update', $this->day2), [
                'records' => [
                    [
                        'goza_application_id' => $this->appNormal->id,
                        'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
                        'payment_completed' => '1',
                        'collected_amount' => 14000,
                    ],
                    [
                        'goza_application_id' => $this->appUnplaced->id,
                        'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
                        'payment_completed' => '1',
                        'collected_amount' => 5000,
                    ],
                ],
            ])->assertRedirect(route('timetables.goza.checkin.index', $this->day2));

        // 1日目済の店舗はサーバー側で false / 0円 に強制されること
        $this->assertDatabaseHas('goza_day_checkins', [
            'goza_application_id' => $this->appNormal->id,
            'timetable_id' => $this->day2->id,
            'attendance_status' => 'checked_in',
            'payment_completed' => 0,
            'collected_amount' => 0,
        ]);
        // 1日目キャンセルの店舗は2日目に初回集金できること
        $this->assertDatabaseHas('goza_day_checkins', [
            'goza_application_id' => $this->appUnplaced->id,
            'timetable_id' => $this->day2->id,
            'attendance_status' => 'checked_in',
            'payment_completed' => 1,
            'collected_amount' => 5000,
        ]);
    }

    public function test_participation_day_scoping_excludes_other_day_only_vendors_but_keeps_unplaced(): void
    {
        $vendorDay1Only = Vendor::factory()->create(['name' => '1日目限定商店']);
        GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorDay1Only->id,
            'application_code' => 'GZ-2026-D1',
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $mDay1 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'vendor_id' => $vendorDay1Only->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Day1->value,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $mDay1->id,
            'code' => 'A11',
            'pos_x' => 120.0,
            'pos_y' => 100.0,
        ]);

        $vendorDay2Only = Vendor::factory()->create(['name' => '2日目限定商店']);
        GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorDay2Only->id,
            'application_code' => 'GZ-2026-D2',
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $mDay2 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'vendor_id' => $vendorDay2Only->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Day2->value,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $mDay2->id,
            'code' => 'A12',
            'pos_x' => 140.0,
            'pos_y' => 100.0,
        ]);

        $day1Res = $this->actingAs($this->admin)->get(route('timetables.goza.checkin.index', $this->day1));
        $day1Res->assertOk();
        $day1Res->assertSee('1日目限定商店');
        $day1Res->assertSee('未配置テスト商店');
        $day1Res->assertDontSee('2日目限定商店');

        $day2Res = $this->actingAs($this->admin)->get(route('timetables.goza.checkin.index', $this->day2));
        $day2Res->assertOk();
        $day2Res->assertSee('2日目限定商店');
        $day2Res->assertSee('未配置テスト商店');
        $day2Res->assertDontSee('1日目限定商店');
    }

    public function test_obsolete_routes_return_404_and_viewer_cannot_bulk_update(): void
    {
        $this->actingAs($this->admin)->get("/timetables/{$this->day1->id}/goza/setup-patrol")->assertStatus(404);
        $this->actingAs($this->admin)->post("/timetables/{$this->day1->id}/goza/setup-patrol/{$this->appNormal->id}/check")->assertStatus(404);
        $this->actingAs($this->admin)->post("/timetables/{$this->day1->id}/goza/checkin/{$this->appNormal->id}")->assertStatus(404);
        $this->actingAs($this->admin)->post("/timetables/{$this->day1->id}/goza/checkin/{$this->appNormal->id}/handovers")->assertStatus(404);

        $this->actingAs($this->viewer)
            ->post(route('timetables.goza.checkin.bulk-update', $this->day1), [
                'records' => [],
                'item_sales' => [],
            ])->assertStatus(403);
    }

    public function test_incidents_screen_displays_booth_codes_and_two_tabs(): void
    {
        $response = $this->actingAs($this->admin)->get(route('timetables.goza.incidents.index', $this->day1));
        $response->assertOk();
        $response->assertSee('[A01] 通常テスト商店 (GZ-2026-001)');

        preg_match('/<nav aria-label="同グループ内サブナビゲーション".*?<\/nav>/s', (string) $response->getContent(), $navMatches);
        $this->assertNotEmpty($navMatches);
        $this->assertStringContainsString('当日受付・集金', $navMatches[0]);
        $this->assertStringContainsString('インシデント記録', $navMatches[0]);
        $this->assertStringNotContainsString('設営確認巡回', $navMatches[0]);
    }
}
