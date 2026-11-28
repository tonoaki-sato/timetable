<?php

namespace Tests\Feature;

use App\Enums\Goza\GozaApplicationSource;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaEvaluationGrade;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\Goza\GozaMemberType;
use App\Enums\Goza\GozaNotificationStatus;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaRentalItem;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorEvaluation;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\GozaMasterSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Database\Seeders\StaffSeeder;
use Database\Seeders\TimetableSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GozaApplicationManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $viewer;

    private FestivalEdition $edition;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UserSeeder::class);
        $this->seed(StaffSeeder::class);
        $this->seed(TimetableSeeder::class);
        $this->seed(LocationTypeSeeder::class);
        $this->seed(LocationSeeder::class);
        $this->seed(EquipmentSeeder::class);
        $this->seed(GozaMasterSeeder::class);

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->edition = FestivalEdition::where('year', 2026)->firstOrFail();
    }

    public function test_index_renders_applications_evaluations_and_masks_pii_for_viewer(): void
    {
        $vendor = Vendor::factory()->watchlisted()->create([
            'name' => 'テストかき氷本舗',
            'contact' => '045-987-6543',
            'email' => 'secret@example.jp',
            'address' => '保土ケ谷区秘密町1-1',
        ]);
        VendorEvaluation::factory()->create([
            'vendor_id' => $vendor->id,
            'festival_edition_id' => $this->edition->id,
            'grade' => GozaEvaluationGrade::Caution->value,
            'notes' => '評価詳細メモ非公開テスト',
        ]);

        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendor->id,
            'application_code' => 'GZ-2026-0001',
            'source' => GozaApplicationSource::Manual->value,
            'food_hygiene_type' => GozaFoodHygieneType::OnsiteCooking->value,
            'fire_usage_type' => GozaFireUsageType::ElectricityOnly->value,
            'consultation_memo' => '非公開相談メモ',
        ]);
        $app->lines()->create([
            'booth_category' => GozaBoothCategory::FoodOnsiteCooking->value,
            'booth_units' => 1.0,
            'unit_fee' => 12000,
            'subtotal_fee' => 12000,
        ]);

        // operator/admin には詳細表示・スクリプト・一括審査バー・モーダルDOMが描画されること
        $adminRes = $this->actingAs($this->admin)->get(route('goza.applications.index', ['festival_edition_id' => $this->edition->id]));
        $adminRes->assertStatus(200);
        $adminRes->assertSee('GZ-2026-0001');
        $adminRes->assertSee('テストかき氷本舗');
        $adminRes->assertSee('★ 要注意');
        $adminRes->assertSee('id="gozaBulkReviewBar"', false);
        $adminRes->assertSee('class="bulk-review-checkbox', false);
        $adminRes->assertSee('id="modal-goza-app-detail"', false);
        $adminRes->assertSee('id="modal-goza-app-form"', false);
        $adminRes->assertSee('id="modal-goza-app-review"', false);
        $adminContent = (string) $adminRes->getContent();
        $this->assertMatchesRegularExpression('/goza-applications(?:-[a-zA-Z0-9_-]+)?\.js/', $adminContent);
        $this->assertStringNotContainsString('rose-', $adminContent);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $adminContent);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $adminContent);

        // viewer には個人情報・評価詳細・要注意・相談メモ・一括審査バーが非表示であること
        $viewerRes = $this->actingAs($this->viewer)->get(route('goza.applications.index', ['festival_edition_id' => $this->edition->id]));
        $viewerRes->assertStatus(200);
        $viewerRes->assertSee('テストかき氷本舗');
        $viewerRes->assertDontSee('045-987-6543');
        $viewerRes->assertDontSee('secret@example.jp');
        $viewerRes->assertDontSee('保土ケ谷区秘密町1-1');
        $viewerRes->assertDontSee('評価詳細メモ非公開テスト');
        $viewerRes->assertDontSee('非公開相談メモ');
        $viewerRes->assertDontSee('id="gozaBulkReviewBar"', false);
        $viewerRes->assertDontSee('bulk-review-checkbox', false);
    }

    public function test_bulk_review_updates_selected_applications_respects_rbac_and_preserves_filter_query(): void
    {
        $v1 = Vendor::factory()->create(['name' => '一括テスト商店A']);
        $v2 = Vendor::factory()->create(['name' => '一括テスト商店B']);

        $app1 = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $v1->id,
            'application_code' => 'GZ-2026-9001',
            'status' => GozaApplicationStatus::Received->value,
            'notification_status' => GozaNotificationStatus::Pending->value,
            'is_confirmed' => false,
            'notified_at' => null,
        ]);
        $app2 = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $v2->id,
            'application_code' => 'GZ-2026-9002',
            'status' => GozaApplicationStatus::Received->value,
            'notification_status' => GozaNotificationStatus::Pending->value,
            'is_confirmed' => false,
            'notified_at' => null,
        ]);

        // viewer は 403
        $this->actingAs($this->viewer)
            ->patch(route('goza.applications.bulk-review'), [
                'application_ids' => [$app1->id, $app2->id],
                'apply_status' => '1',
                'status' => GozaApplicationStatus::Approved->value,
            ])
            ->assertStatus(403);

        // 適用項目ゼロはバリデーションエラー
        $this->actingAs($this->operator)
            ->patch(route('goza.applications.bulk-review'), [
                'application_ids' => [$app1->id],
            ])
            ->assertSessionHasErrors('apply_status');

        // operator による一括審査・通知・確認済・優先ランク更新＆フィルタ維持リダイレクト
        $this->actingAs($this->operator)
            ->patch(route('goza.applications.bulk-review'), [
                'application_ids' => [$app1->id, $app2->id],
                'apply_status' => '1',
                'status' => GozaApplicationStatus::Approved->value,
                'apply_notification_status' => '1',
                'notification_status' => GozaNotificationStatus::Sent->value,
                'apply_is_confirmed' => '1',
                'is_confirmed' => '1',
                'apply_priority_rank' => '1',
                'priority_rank' => '2',
                'return_query' => [
                    'festival_edition_id' => (string) $this->edition->id,
                    'search' => '一括テスト',
                ],
            ])
            ->assertRedirect(route('goza.applications.index', [
                'festival_edition_id' => $this->edition->id,
                'search' => '一括テスト',
            ]));

        foreach ([$app1, $app2] as $app) {
            $app->refresh();
            $this->assertSame(GozaApplicationStatus::Approved->value, $app->status);
            $this->assertSame(GozaNotificationStatus::Sent->value, $app->notification_status);
            $this->assertTrue($app->is_confirmed);
            $this->assertSame(2, $app->priority_rank);
            $this->assertNotNull($app->notified_at);
        }

        // 未通知に戻すと notified_at が null にリセットされること
        $this->actingAs($this->admin)
            ->patch(route('goza.applications.bulk-review'), [
                'application_ids' => [$app1->id],
                'apply_notification_status' => '1',
                'notification_status' => GozaNotificationStatus::Pending->value,
            ])
            ->assertRedirect();

        $app1->refresh();
        $this->assertSame(GozaNotificationStatus::Pending->value, $app1->notification_status);
        $this->assertNull($app1->notified_at);
    }

    public function test_manual_registration_mixed_categories_update_review_and_fee_adjustment_rules(): void
    {
        $tarp = GozaRentalItem::where('name', 'タープテント')->firstOrFail();
        $weight = GozaRentalItem::where('name', 'ウエイト（単品）')->firstOrFail();

        // 1. operator が手動登録（特例調整額を送っても無視され0円となる、電動かき氷=food_onsite_cooking + electricity_only）
        $this->actingAs($this->operator)->post(route('goza.applications.store'), [
            'festival_edition_id' => $this->edition->id,
            'new_vendor_name' => '宿場かき氷堂',
            'new_vendor_contact_person' => '氷川 太郎',
            'new_vendor_contact' => '090-1234-5678',
            'member_type' => GozaMemberType::Member->value,
            'food_hygiene_type' => GozaFoodHygieneType::OnsiteCooking->value,
            'fire_usage_type' => GozaFireUsageType::ElectricityOnly->value,
            'items_summary' => '電動かき氷',
            'agreed_rules' => '1',
            'is_confirmed' => '1',
            'fee_adjustment' => -5000,
            'lines' => [
                ['booth_category' => GozaBoothCategory::General->value, 'booth_units' => 1.0],
                ['booth_category' => GozaBoothCategory::FoodOnsiteCooking->value, 'booth_units' => 0.5],
            ],
            'equipments' => [
                ['goza_rental_item_id' => $tarp->id, 'requested_qty' => 1],
                ['goza_rental_item_id' => $weight->id, 'requested_qty' => 2],
            ],
        ])->assertRedirect();

        $app = GozaApplication::with(['lines', 'equipments', 'vendor'])->firstOrFail();
        $this->assertSame('宿場かき氷堂', $app->vendor?->name);
        $this->assertSame(0, $app->fee_adjustment);
        // 加盟店: general 1.0 (2000) + food_onsite_cooking 0.5 (6000*0.5=3000) = 5000, 備品: 5000 + 250*2 = 5500, 計 10500
        $this->assertSame(5000, $app->booth_fee_subtotal);
        $this->assertSame(5500, $app->rental_fee_subtotal);
        $this->assertSame(10500, $app->total_fee);
        $this->assertTrue($app->needs_three_side_screen);
        $this->assertSame(GozaFireUsageType::ElectricityOnly->value, $app->fire_usage_type);

        // 2. admin が特例調整額を理由付きで更新できること（理由なし時はエラー）
        $this->actingAs($this->admin)->put(route('goza.applications.update', $app), [
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $app->vendor_id,
            'member_type' => GozaMemberType::Member->value,
            'food_hygiene_type' => GozaFoodHygieneType::OnsiteCooking->value,
            'fire_usage_type' => GozaFireUsageType::ElectricityOnly->value,
            'fee_adjustment' => -1000,
            'adjustment_reason' => '',
            'lines' => [
                ['booth_category' => GozaBoothCategory::General->value, 'booth_units' => 1.0],
            ],
        ])->assertSessionHasErrors('adjustment_reason');

        $this->actingAs($this->admin)->put(route('goza.applications.update', $app), [
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $app->vendor_id,
            'member_type' => GozaMemberType::Member->value,
            'food_hygiene_type' => GozaFoodHygieneType::OnsiteCooking->value,
            'fire_usage_type' => GozaFireUsageType::ElectricityOnly->value,
            'fee_adjustment' => -1000,
            'adjustment_reason' => '商店街協賛減免',
            'lines' => [
                ['booth_category' => GozaBoothCategory::General->value, 'booth_units' => 1.0],
                ['booth_category' => GozaBoothCategory::FoodOnsiteCooking->value, 'booth_units' => 0.5],
            ],
            'equipments' => [
                ['goza_rental_item_id' => $tarp->id, 'requested_qty' => 1],
            ],
        ])->assertRedirect();

        $app->refresh();
        $this->assertSame(-1000, $app->fee_adjustment);
        $this->assertSame(9000, $app->total_fee); // 5000 + 5000 - 1000

        // 3. 審査・優先ランク・結果通知更新
        $this->actingAs($this->operator)->patch(route('goza.applications.review', $app), [
            'priority_rank' => 1,
            'status' => GozaApplicationStatus::Approved->value,
            'is_confirmed' => '1',
            'notification_status' => GozaNotificationStatus::Called->value,
            'consultation_memo' => '電話連絡完了',
        ])->assertRedirect();

        $app->refresh();
        $this->assertSame(1, $app->priority_rank);
        $this->assertSame(GozaApplicationStatus::Approved->value, $app->status);
        $this->assertSame(GozaNotificationStatus::Called->value, $app->notification_status);
        $this->assertNotNull($app->notified_at);

        // 4. 削除は admin のみ可
        $this->actingAs($this->operator)->delete(route('goza.applications.destroy', $app))->assertStatus(403);
        $this->actingAs($this->admin)->delete(route('goza.applications.destroy', $app))->assertRedirect();
        $this->assertDatabaseMissing('goza_applications', ['id' => $app->id]);
    }

    public function test_goza_screens_sync_with_global_edition_context_without_duplicate_selectors(): void
    {
        $edition2035 = FestivalEdition::factory()->create([
            'year' => 2035,
            'edition_number' => 43,
            'name' => '第43回 保土ケ谷宿場まつり（2035）',
        ]);

        $vendor2035 = Vendor::factory()->create(['name' => '2035年同期テスト商店']);
        GozaApplication::factory()->create([
            'festival_edition_id' => $edition2035->id,
            'vendor_id' => $vendor2035->id,
            'application_code' => 'GZ-2035-0099',
            'source' => GozaApplicationSource::Manual->value,
            'status' => GozaApplicationStatus::Approved->value,
        ]);

        // ヘッダーのグローバル回次切替（WorkspaceContextService）で 2035回次を選択
        $this->actingAs($this->admin)
            ->post(route('workspace-context.update'), [
                'changed_field' => 'edition',
                'festival_edition_id' => $edition2035->id,
                'current_url' => '/goza/applications',
            ])
            ->assertRedirect('/goza/applications?festival_edition_id='.$edition2035->id);

        // クエリ未指定でもセッションの選択回次が反映され、重複回次セレクトが出ないこと
        $appRes = $this->actingAs($this->admin)->get(route('goza.applications.index'));
        $appRes->assertOk()
            ->assertSee('GZ-2035-0099')
            ->assertSee('2035年同期テスト商店')
            ->assertDontSee('id="selectApplicationEdition"', false)
            ->assertSee('id="global-edition-select"', false);

        $summaryRes = $this->actingAs($this->admin)->get(route('goza.equipments.summary'));
        $summaryRes->assertOk()
            ->assertSee('第43回 保土ケ谷宿場まつり（2035）')
            ->assertDontSee('id="selectSummaryEdition"', false)
            ->assertDontSee('id="gozaEquipmentFilterForm"', false)
            ->assertSee('id="global-edition-select"', false);

        $settleRes = $this->actingAs($this->admin)->get(route('goza.settlement.index'));
        $settleRes->assertOk()
            ->assertSee('第43回 保土ケ谷宿場まつり（2035）')
            ->assertDontSee('id="selectSettlementEdition"', false)
            ->assertDontSee('id="settlementEditionForm"', false)
            ->assertSee('id="global-edition-select"', false);
    }
}
