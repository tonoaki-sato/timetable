<?php

namespace Tests\Feature;

use App\Enums\BoothCategory;
use App\Enums\BoothType;
use App\Enums\EquipmentCategory;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaEvaluationGrade;
use App\Enums\Goza\GozaExtinguisherAllocationType;
use App\Enums\Goza\GozaExtinguisherStatus;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaIncidentCategory;
use App\Enums\Goza\GozaIncidentSeverity;
use App\Enums\LayoutItemStatus;
use App\Enums\LayoutItemType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayEquipmentHandover;
use App\Models\GozaExtinguisherAllocation;
use App\Models\GozaIncident;
use App\Models\GozaPricingSetting;
use App\Models\GozaRentalItem;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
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

    protected LayoutMap $mapDay1;

    protected LayoutMap $mapDay2;

    protected LayoutArea $area;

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

        $this->mapDay1 = LayoutMap::create(['timetable_id' => $this->day1->id, 'name' => '1日目配置図']);
        $this->mapDay2 = LayoutMap::create(['timetable_id' => $this->day2->id, 'name' => '2日目配置図']);
        $this->area = LayoutArea::create(['name' => 'A列', 'display_order' => 10, 'is_active' => true]);

        GozaPricingSetting::factory()->create(['setting_key' => 'garbage_bag_45l_price', 'amount' => 100]);
        GozaPricingSetting::factory()->create(['setting_key' => 'garbage_bag_70l_price', 'amount' => 150]);

        $tableEquip = Equipment::factory()->rental()->create(['category' => EquipmentCategory::GozaTable->value]);
        $tableRental = GozaRentalItem::factory()->create(['equipment_id' => $tableEquip->id, 'name' => '長机', 'unit_label' => '台']);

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

        // 両日のブース配置＋1日目の共用消火器
        $exDay1 = GozaExtinguisherAllocation::factory()->create([
            'timetable_id' => $this->day1->id,
            'extinguisher_code' => 'EX-01',
            'allocation_type' => GozaExtinguisherAllocationType::SharedPair->value,
        ]);

        foreach ([$this->mapDay1, $this->mapDay2] as $map) {
            LayoutItem::create([
                'layout_map_id' => $map->id,
                'layout_area_id' => $this->area->id,
                'item_type' => LayoutItemType::Booth,
                'code' => 'A01',
                'vendor_id' => $v1->id,
                'goza_application_id' => $this->appNormal->id,
                'extinguisher_allocation_id' => $map->id === $this->mapDay1->id ? $exDay1->id : null,
                'status' => LayoutItemStatus::Confirmed,
                'category' => BoothCategory::GozaOutdoorCooking->value,
                'booth_type' => BoothType::Tent->value,
                'fire_usage_type' => GozaFireUsageType::Fire->value,
            ]);
            LayoutItem::create([
                'layout_map_id' => $map->id,
                'layout_area_id' => $this->area->id,
                'item_type' => LayoutItemType::Booth,
                'code' => 'A02',
                'vendor_id' => $v2->id,
                'goza_application_id' => $this->appDay1Cancel->id,
                'extinguisher_allocation_id' => $map->id === $this->mapDay1->id ? $exDay1->id : null,
                'status' => LayoutItemStatus::Confirmed,
                'category' => BoothCategory::GozaOutdoorCooking->value,
                'booth_type' => BoothType::Tent->value,
                'fire_usage_type' => GozaFireUsageType::Fire->value,
            ]);
        }
    }

    public function test_two_day_reception_prevents_double_billing_and_supports_day1_cancel_to_day2_participation(): void
    {
        // 1日目: 通常店舗が集金・許可証/基本袋交付・追加袋販売・備品2台引渡＆終了時2台返却
        $this->actingAs($this->admin)
            ->post(route('timetables.goza.checkin.update', [$this->day1, $this->appNormal]), [
                'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
                'payment_completed' => '1',
                'collected_amount' => 14000,
                'permit_issued' => '1',
                'base_garbage_bags_issued' => '1',
                'extra_bag_45l_qty' => 2,
                'extra_bag_70l_qty' => 1,
            ])
            ->assertRedirect(route('timetables.goza.checkin.index', $this->day1));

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
            ->post(route('timetables.goza.checkin.handovers', [$this->day1, $this->appNormal]), [
                'items' => [
                    [
                        'goza_application_equipment_id' => $this->equipNormal->id,
                        'delivered_qty' => 2,
                        'returned_qty' => 2,
                        'condition_notes' => '1日目夕方異常なし返却',
                    ],
                ],
            ])
            ->assertRedirect(route('timetables.goza.checkin.index', $this->day1));

        // 1日目: 欠席店舗を当日キャンセル (未集金・未交付・引渡0)
        $this->actingAs($this->admin)
            ->post(route('timetables.goza.checkin.update', [$this->day1, $this->appDay1Cancel]), [
                'attendance_status' => GozaAttendanceStatus::Cancelled->value,
            ])
            ->assertRedirect(route('timetables.goza.checkin.index', $this->day1));

        // 申込全体の approved ステータスは維持されていること（2日目出店を可能にする）
        $this->assertSame(GozaApplicationStatus::Approved->value, $this->appDay1Cancel->fresh()->status);

        // 2日目受付画面表示確認:
        // - 両日店舗は「本祭1日目で集金済」「本祭1日目済」
        // - 1日目キャンセル店舗は依然一覧に存在し「要集金 ¥6,000」と表示されること
        $day2View = $this->actingAs($this->admin)
            ->get(route('timetables.goza.checkin.index', $this->day2));
        $day2View->assertStatus(200);
        $day2View->assertSee('両日出店商店');
        $day2View->assertSee('初日欠席商店');
        $day2View->assertSee('✓ 本祭1日目で集金済');
        $day2View->assertSee('要集金 ¥6,000');

        $content = $day2View->getContent();
        $this->assertStringNotContainsString('rose-', $content);
        $this->assertTrue(str_contains($content, 'goza-checkin.js') || str_contains($content, 'goza-checkin-'));

        // 2日目: 仮にクライアントから二重集金・二重交付フラグを送ってもサーバー側で0円・false固定され二重防止される
        $this->actingAs($this->admin)
            ->post(route('timetables.goza.checkin.update', [$this->day2, $this->appNormal]), [
                'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
                'payment_completed' => '1',
                'collected_amount' => 14000,
                'permit_issued' => '1',
                'base_garbage_bags_issued' => '1',
            ])
            ->assertRedirect();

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
            ->post(route('timetables.goza.checkin.update', [$this->day2, $this->appDay1Cancel]), [
                'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
                'payment_completed' => '1',
                'permit_issued' => '1',
                'base_garbage_bags_issued' => '1',
            ])
            ->assertRedirect();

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
            ->post(route('timetables.goza.checkin.handovers', [$this->day2, $this->appNormal]), [
                'items' => [
                    [
                        'goza_application_equipment_id' => $this->equipNormal->id,
                        'delivered_qty' => 2,
                        'returned_qty' => 2,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(
            2,
            GozaDayEquipmentHandover::where('goza_application_equipment_id', $this->equipNormal->id)->count()
        );
    }

    public function test_setup_patrol_shows_shared_pair_with_one_absent_and_records_extinguisher_delivery_and_collection(): void
    {
        // A02 を1日目当日キャンセルにする
        GozaDayCheckin::create([
            'goza_application_id' => $this->appDay1Cancel->id,
            'timetable_id' => $this->day1->id,
            'attendance_status' => GozaAttendanceStatus::Cancelled->value,
        ]);

        $ex = GozaExtinguisherAllocation::where('timetable_id', $this->day1->id)->firstOrFail();

        $response = $this->actingAs($this->admin)
            ->get(route('timetables.goza.setup-patrol.index', $this->day1));

        $response->assertStatus(200);
        $response->assertSee('片方欠席・出席ブースへ1本持参');
        $content = $response->getContent();
        $this->assertStringNotContainsString('rose-', $content);
        $this->assertTrue(str_contains($content, 'goza-setup-patrol.js') || str_contains($content, 'goza-setup-patrol-'));

        // 設営チェック保存
        $this->actingAs($this->admin)
            ->post(route('timetables.goza.setup-patrol.check', [$this->day1, $this->appNormal]), [
                'weight_checked' => '1',
                'screen_checked' => '1',
                'permit_displayed' => '1',
            ])
            ->assertRedirect(route('timetables.goza.setup-patrol.index', $this->day1));

        $this->assertDatabaseHas('goza_day_checkins', [
            'goza_application_id' => $this->appNormal->id,
            'timetable_id' => $this->day1->id,
            'weight_checked' => 1,
            'screen_checked' => 1,
            'permit_displayed' => 1,
        ]);

        // 消火器ブース持参配布 → 17時回収
        $this->actingAs($this->admin)
            ->post(route('timetables.goza.setup-patrol.extinguishers', [$this->day1, $ex]), ['action' => 'distribute'])
            ->assertRedirect();
        $this->assertSame(GozaExtinguisherStatus::Distributed->value, $ex->fresh()->distribution_status);
        $this->assertNotNull($ex->fresh()->distributed_at);

        $this->actingAs($this->admin)
            ->post(route('timetables.goza.setup-patrol.extinguishers', [$this->day1, $ex]), ['action' => 'collect'])
            ->assertRedirect();
        $this->assertSame(GozaExtinguisherStatus::Collected->value, $ex->fresh()->distribution_status);
        $this->assertNotNull($ex->fresh()->collected_at);
    }

    public function test_incidents_and_settlement_bulk_evaluations_and_rbac(): void
    {
        // viewer は受付更新・インシデント登録・一括評価保存ともに 403
        $this->actingAs($this->viewer)
            ->post(route('timetables.goza.checkin.update', [$this->day1, $this->appNormal]), [
                'attendance_status' => GozaAttendanceStatus::CheckedIn->value,
            ])
            ->assertStatus(403);

        $this->actingAs($this->viewer)
            ->post(route('timetables.goza.incidents.store', $this->day1), [
                'category' => GozaIncidentCategory::BoundaryViolation->value,
                'severity' => GozaIncidentSeverity::Warning->value,
                'description' => 'テスト',
            ])
            ->assertStatus(403);

        // 管理者によるインシデント記録
        $this->actingAs($this->admin)
            ->post(route('timetables.goza.incidents.store', $this->day1), [
                'goza_application_id' => $this->appNormal->id,
                'category' => GozaIncidentCategory::NoiseSpeaker->value,
                'severity' => GozaIncidentSeverity::Warning->value,
                'description' => '拡声器音量超過のため改善依頼',
            ])
            ->assertRedirect(route('timetables.goza.incidents.index', $this->day1));

        $incident = GozaIncident::where('goza_application_id', $this->appNormal->id)->firstOrFail();

        // インシデント一覧確認
        $incRes = $this->actingAs($this->admin)->get(route('timetables.goza.incidents.index', $this->day1));
        $incRes->assertStatus(200);
        $incRes->assertSee('拡声器音量超過のため改善依頼');
        $this->assertStringNotContainsString('rose-', $incRes->getContent());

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
        $this->assertTrue(str_contains($settleContent, 'goza-settlement.js') || str_contains($settleContent, 'goza-settlement-'));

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

        // インシデント削除
        $this->actingAs($this->admin)
            ->delete(route('timetables.goza.incidents.destroy', [$this->day1, $incident]))
            ->assertRedirect(route('timetables.goza.incidents.index', $this->day1));
        $this->assertDatabaseMissing('goza_incidents', ['id' => $incident->id]);
    }
}
