<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaEvaluationGrade;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaIncidentCategory;
use App\Enums\Goza\GozaIncidentSeverity;
use App\Enums\Goza\GozaRentalItemRole;
use App\Enums\ParticipationDay;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayEquipmentHandover;
use App\Models\GozaIncident;
use App\Models\GozaPricingSetting;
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

    protected Area $area;

    protected SiteMap $siteMap;

    protected GozaApplication $appNormal;

    protected GozaApplication $appDay1Cancel;

    protected $equipNormal;

    protected $equipCancel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->edition = FestivalEdition::factory()->create(['year' => 2026, 'name' => '第2026回ござ市', 'status' => 'open']);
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

        GozaPricingSetting::factory()->create(['setting_key' => 'garbage_bag_45l_price', 'amount' => 100]);
        GozaPricingSetting::factory()->create(['setting_key' => 'garbage_bag_70l_price', 'amount' => 150]);

        $tableEquip = Equipment::factory()->rental()->create();
        $tableRental = GozaRentalItem::factory()->create([
            'equipment_id' => $tableEquip->id,
            'item_role' => GozaRentalItemRole::Table->value,
            'name' => '長机',
            'unit_label' => '台',
        ]);

        $v1 = Vendor::factory()->create(['name' => '両日出店商店']);
        $v2 = Vendor::factory()->create(['name' => '初日欠席商店']);

        $this->appNormal = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $v1->id,
            'application_code' => 'GZ-001',
            'status' => GozaApplicationStatus::Approved->value,
            'total_fee' => 14000,
            'booth_fee_subtotal' => 12000,
            'rental_fee_subtotal' => 2000,
            'fire_usage_type' => GozaFireUsageType::Fire->value,
            'needs_three_side_screen' => true,
        ]);
        $this->equipNormal = $this->appNormal->equipments()->create([
            'goza_rental_item_id' => $tableRental->id,
            'requested_qty' => 2,
            'unit_price' => 1000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
            'subtotal_fee' => 2000,
        ]);

        $this->appDay1Cancel = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $v2->id,
            'application_code' => 'GZ-002',
            'status' => GozaApplicationStatus::Approved->value,
            'total_fee' => 6000,
            'booth_fee_subtotal' => 5000,
            'rental_fee_subtotal' => 1000,
            'fire_usage_type' => GozaFireUsageType::Fire->value,
        ]);
        $this->equipCancel = $this->appDay1Cancel->equipments()->create([
            'goza_rental_item_id' => $tableRental->id,
            'requested_qty' => 1,
            'unit_price' => 1000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
            'subtotal_fee' => 1000,
        ]);

        // 両日のブース配置（開催回次単位・デフォルト両日）
        $m1 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'vendor_id' => $v1->id,
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        $m1->gozaBoothAssignment()->create([
            'goza_application_id' => $this->appNormal->id,
            'booth_units' => 1.0,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $m1->id,
            'code' => 'A01',
            'pos_x' => 100.0,
            'pos_y' => 100.0,
        ]);

        $m2 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'vendor_id' => $v2->id,
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        $m2->gozaBoothAssignment()->create([
            'goza_application_id' => $this->appDay1Cancel->id,
            'booth_units' => 1.0,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $m2->id,
            'code' => 'A02',
            'pos_x' => 120.0,
            'pos_y' => 100.0,
        ]);
    }

    public function test_two_day_reception_prevents_double_billing_and_supports_day1_cancel_to_day2_participation(): void
    {
        // 1日目: 通常店舗が集金・許可証/基本袋交付・追加袋販売・備品2台引渡＆終了時2台返却 (JSON一本化)
        $resDay1 = $this->actingAs($this->admin)
            ->postJson(route('timetables.goza.checkin.update', [$this->day1, $this->appNormal]), [
                'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
                'payment_completed' => true,
                'collected_amount' => 14000,
                'permit_issued' => true,
                'base_garbage_bags_issued' => true,
                'extra_bag_45l_qty' => 2,
                'extra_bag_70l_qty' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('row.application_id', $this->appNormal->id)
            ->assertJsonPath('row.collected_amount', 14000)
            ->assertJsonPath('summary.collected_today_amount', 14000)
            ->assertJsonPath('summary.extra_bag_sales_today_amount', 350);

        $this->assertNotEmpty($resDay1->json('message'));

        $this->assertDatabaseHas('goza_day_checkins', [
            'goza_application_id' => $this->appNormal->id,
            'timetable_id' => $this->day1->id,
            'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
            'payment_completed' => 1,
            'collected_amount' => 14000,
            'extra_bag_sales_amount' => 350, // 2*100 + 1*150
        ]);

        // 1日目備品引渡2 -> 返却2
        $this->actingAs($this->admin)
            ->postJson(route('timetables.goza.checkin.handovers', [$this->day1, $this->appNormal]), [
                'items' => [
                    [
                        'goza_application_equipment_id' => $this->equipNormal->id,
                        'delivered_qty' => 2,
                        'returned_qty' => 2,
                        'condition_notes' => '1日目夕方異常なし返却',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('row.delivered_equip_total', 2)
            ->assertJsonPath('row.returned_equip_total', 2)
            ->assertJsonPath('row.unreturned_qty', 0);

        // 1日目: 欠席店舗を当日キャンセル (未集金・未交付・引渡0)
        $this->actingAs($this->admin)
            ->postJson(route('timetables.goza.checkin.update', [$this->day1, $this->appDay1Cancel]), [
                'attendance_status' => GozaAttendanceStatus::Cancelled->value,
            ])
            ->assertOk()
            ->assertJsonPath('row.is_absent', true)
            ->assertJsonPath('summary.absent_count', 1);

        // 申込全体の approved ステータスは維持されていること（2日目出店を可能にする）
        $this->assertSame(GozaApplicationStatus::Approved->value, $this->appDay1Cancel->fresh()->status);

        // 2日目受付画面表示確認:
        // - 両日店舗は「本祭1日目で集金済」
        // - 1日目キャンセル店舗は依然一覧に存在し「要集金 ¥6,000」と表示されること
        $day2View = $this->actingAs($this->admin)
            ->get(route('timetables.goza.checkin.index', $this->day2));
        $day2View->assertStatus(200);
        $day2View->assertSee('両日出店商店');
        $day2View->assertSee('初日欠席商店');
        $day2View->assertSee('✓ 本祭1日目で集金済');
        $day2View->assertSee('要集金 ¥6,000');
        $day2View->assertSee('id="gozaCheckinModal"', false);
        $day2View->assertSee('id="gozaHandoverModal"', false);

        $content = $day2View->getContent();
        $this->assertStringNotContainsString('rose-', $content);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $content);
        $this->assertTrue(str_contains($content, 'goza-checkin.js') || str_contains($content, 'goza-checkin-'));

        // 2日目: 仮にクライアントから二重集金・二重交付フラグを送ってもサーバー側で0円・false固定され二重防止される
        $this->actingAs($this->admin)
            ->postJson(route('timetables.goza.checkin.update', [$this->day2, $this->appNormal]), [
                'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
                'payment_completed' => true,
                'collected_amount' => 14000,
                'permit_issued' => true,
                'base_garbage_bags_issued' => true,
            ])
            ->assertOk()
            ->assertJsonPath('row.paid_other_day', true)
            ->assertJsonPath('row.collected_amount', 0);

        $this->assertDatabaseHas('goza_day_checkins', [
            'goza_application_id' => $this->appNormal->id,
            'timetable_id' => $this->day2->id,
            'payment_completed' => 0,
            'collected_amount' => 0,
            'permit_issued' => 0,
            'base_garbage_bags_issued' => 0,
        ]);

        // 2日目: 1日目キャンセル店舗が出席し初回集金(2日分込み6,000円)・初回交付・備品初回引渡/返却を行う
        $this->actingAs($this->admin)
            ->postJson(route('timetables.goza.checkin.update', [$this->day2, $this->appDay1Cancel]), [
                'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
                'payment_completed' => true,
                'permit_issued' => true,
                'base_garbage_bags_issued' => true,
            ])
            ->assertOk()
            ->assertJsonPath('row.collected_amount', 6000);

        $this->assertDatabaseHas('goza_day_checkins', [
            'goza_application_id' => $this->appDay1Cancel->id,
            'timetable_id' => $this->day2->id,
            'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
            'payment_completed' => 1,
            'collected_amount' => 6000,
            'permit_issued' => 1,
            'base_garbage_bags_issued' => 1,
        ]);

        // 2日目に両日店舗へ備品再貸出記録（1日目返却履歴と独立して保存されること）
        $this->actingAs($this->admin)
            ->postJson(route('timetables.goza.checkin.handovers', [$this->day2, $this->appNormal]), [
                'items' => [
                    [
                        'goza_application_equipment_id' => $this->equipNormal->id,
                        'delivered_qty' => 2,
                        'returned_qty' => 2,
                    ],
                ],
            ])
            ->assertOk();

        $this->assertSame(
            2,
            GozaDayEquipmentHandover::where('goza_application_equipment_id', $this->equipNormal->id)->count()
        );
    }

    public function test_setup_patrol_shows_absent_status_and_records_setup_check(): void
    {
        // A02 を1日目当日キャンセルにする
        GozaDayCheckin::create([
            'goza_application_id' => $this->appDay1Cancel->id,
            'timetable_id' => $this->day1->id,
            'attendance_status' => GozaAttendanceStatus::Cancelled->value,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('timetables.goza.setup-patrol.index', $this->day1));

        $response->assertStatus(200);
        $response->assertSee('設営確認巡回');
        $content = $response->getContent();
        $this->assertStringNotContainsString('rose-', $content);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $content);
        $this->assertTrue(str_contains($content, 'goza-setup-patrol.js') || str_contains($content, 'goza-setup-patrol-'));

        // 設営チェック保存 (JSON)
        $this->actingAs($this->admin)
            ->postJson(route('timetables.goza.setup-patrol.check', [$this->day1, $this->appNormal]), [
                'weight_checked' => true,
                'screen_checked' => true,
                'permit_displayed' => true,
            ])
            ->assertOk()
            ->assertJsonPath('booth.application_id', $this->appNormal->id)
            ->assertJsonPath('booth.is_completed', true)
            ->assertJsonPath('summary.patrol_completed', 1)
            ->assertJsonPath('summary.patrol_incomplete', 0)
            ->assertJsonPath('summary.patrol_absent', 1);

        $this->assertDatabaseHas('goza_day_checkins', [
            'goza_application_id' => $this->appNormal->id,
            'timetable_id' => $this->day1->id,
            'weight_checked' => 1,
            'screen_checked' => 1,
            'permit_displayed' => 1,
        ]);
    }

    public function test_incidents_and_settlement_bulk_evaluations_and_rbac(): void
    {
        // viewer は受付更新・設営チェック・インシデント登録ともに 403
        $this->actingAs($this->viewer)
            ->postJson(route('timetables.goza.checkin.update', [$this->day1, $this->appNormal]), [
                'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
            ])
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->postJson(route('timetables.goza.setup-patrol.check', [$this->day1, $this->appNormal]), [
                'weight_checked' => true,
            ])
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->postJson(route('timetables.goza.incidents.store', $this->day1), [
                'category' => GozaIncidentCategory::BoundaryViolation->value,
                'severity' => GozaIncidentSeverity::Warning->value,
                'description' => 'テスト',
            ])
            ->assertStatus(403);

        // クエリパラメータ指定でインシデント画面を開くと対象出店者が初期選択されること
        $presetRes = $this->actingAs($this->admin)->get(route('timetables.goza.incidents.index', [
            $this->day1,
            'goza_application_id' => $this->appNormal->id,
        ]));
        $presetRes->assertOk();
        $presetContent = $presetRes->getContent();
        $this->assertMatchesRegularExpression('/<option\s+value="'.$this->appNormal->id.'"\s+selected>/', $presetContent);
        $this->assertTrue(str_contains($presetContent, 'goza-incidents.js') || str_contains($presetContent, 'goza-incidents-'));

        // 管理者によるインシデント記録 (JSON 201)
        $this->actingAs($this->admin)
            ->postJson(route('timetables.goza.incidents.store', $this->day1), [
                'goza_application_id' => $this->appNormal->id,
                'category' => GozaIncidentCategory::NoiseSpeaker->value,
                'severity' => GozaIncidentSeverity::Warning->value,
                'description' => '拡声器音量超過のため改善依頼',
            ])
            ->assertCreated()
            ->assertJsonPath('total_count', 1)
            ->assertJsonPath('incident.description', '拡声器音量超過のため改善依頼');

        $incident = GozaIncident::where('goza_application_id', $this->appNormal->id)->firstOrFail();

        // インシデント一覧確認（子レコード描画状態での Strict CSP 検証）
        $incRes = $this->actingAs($this->admin)->get(route('timetables.goza.incidents.index', $this->day1));
        $incRes->assertStatus(200);
        $incRes->assertSee('拡声器音量超過のため改善依頼');
        $incContent = $incRes->getContent();
        $this->assertStringNotContainsString('rose-', $incContent);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $incContent);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $incContent);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $incContent);

        // 精算サマリー表示 & 年度評価一括確定保存
        GozaDayCheckin::create([
            'goza_application_id' => $this->appNormal->id,
            'timetable_id' => $this->day1->id,
            'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
            'payment_completed' => true,
            'collected_amount' => 14000,
            'extra_bag_sales_amount' => 200,
        ]);

        $settleRes = $this->actingAs($this->admin)
            ->get(route('goza.settlement.index', ['festival_edition_id' => $this->edition->id]));
        $settleRes->assertStatus(200);
        $settleRes->assertSee('事後収支サマリー');
        $settleRes->assertSee('¥14,200');
        $settleContent = $settleRes->getContent();
        $this->assertStringNotContainsString('rose-', $settleContent);
        $this->assertStringNotContainsString('id="selectSettlementEdition"', $settleContent);
        $this->assertStringContainsString('id="global-edition-select"', $settleContent);

        $this->actingAs($this->admin)
            ->post(route('goza.settlement.evaluations.bulk-save'), [
                'festival_edition_id' => $this->edition->id,
                'evaluations' => [
                    [
                        'vendor_id' => $this->appNormal->vendor_id,
                        'grade' => GozaEvaluationGrade::Normal->value,
                        'issue_tags' => '拡声器音量, 軽微注意',
                        'notes' => '注意後すぐに音量調整対応済み',
                    ],
                ],
            ])
            ->assertRedirect(route('goza.settlement.index', ['festival_edition_id' => $this->edition->id]));

        $this->assertDatabaseHas('vendor_evaluations', [
            'vendor_id' => $this->appNormal->vendor_id,
            'festival_edition_id' => $this->edition->id,
            'grade' => GozaEvaluationGrade::Normal->value,
            'notes' => '注意後すぐに音量調整対応済み',
        ]);

        // インシデント削除 (JSON 200)
        $this->actingAs($this->admin)
            ->deleteJson(route('timetables.goza.incidents.destroy', [$this->day1, $incident]))
            ->assertOk()
            ->assertJsonPath('deleted_id', $incident->id)
            ->assertJsonPath('total_count', 0);
        $this->assertDatabaseMissing('goza_incidents', ['id' => $incident->id]);
    }

    public function test_participation_day_scoping_controls_setup_patrol_visibility(): void
    {
        $vDay1 = Vendor::factory()->create(['name' => '1日目限定商店']);
        $appDay1 = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vDay1->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $mDay1 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => '1日目限定ブース',
            'vendor_id' => $vDay1->id,
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Day1->value,
        ]);
        $mDay1->gozaBoothAssignment()->create([
            'goza_application_id' => $appDay1->id,
            'booth_units' => 1.0,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $mDay1->id,
            'code' => 'DAY1-ONLY',
            'pos_x' => 140.0,
            'pos_y' => 100.0,
        ]);

        $vDay2 = Vendor::factory()->create(['name' => '2日目限定商店']);
        $appDay2 = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vDay2->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $mDay2 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => '2日目限定ブース',
            'vendor_id' => $vDay2->id,
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Day2->value,
        ]);
        $mDay2->gozaBoothAssignment()->create([
            'goza_application_id' => $appDay2->id,
            'booth_units' => 1.0,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $this->siteMap->id,
            'booth_facility_master_id' => $mDay2->id,
            'code' => 'DAY2-ONLY',
            'pos_x' => 160.0,
            'pos_y' => 100.0,
        ]);

        $day1Patrol = $this->actingAs($this->admin)->get(route('timetables.goza.setup-patrol.index', $this->day1));
        $day1Patrol->assertOk()
            ->assertSee('A01')
            ->assertSee('DAY1-ONLY')
            ->assertDontSee('DAY2-ONLY');

        $day2Patrol = $this->actingAs($this->admin)->get(route('timetables.goza.setup-patrol.index', $this->day2));
        $day2Patrol->assertOk()
            ->assertSee('A01')
            ->assertSee('DAY2-ONLY')
            ->assertDontSee('DAY1-ONLY');
    }
}
