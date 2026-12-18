<?php

namespace Tests\Feature;

use App\Actions\Goza\DownloadGozaApplicationsPdfAction;
use App\DTOs\GozaApplicationFilterDTO;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\Goza\GozaRentalItemRole;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaRentalItem;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GozaApplicationsPdfTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $staff;

    protected User $viewer;

    protected FestivalEdition $edition;

    protected GozaRentalItem $tarpRental;

    protected GozaRentalItem $screenRental;

    protected GozaRentalItem $weightSetRental;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->edition = FestivalEdition::factory()->create([
            'year' => 2026,
            'edition_number' => 34,
            'name' => '第34回 2026',
            'status' => 'open',
        ]);

        $this->screenRental = GozaRentalItem::factory()->create([
            'item_role' => GozaRentalItemRole::Screen->value,
            'name' => 'タープテント用三方幕',
            'unit_price' => 1000,
            'unit_pack_size' => 1,
            'unit_label' => '枚',
            'display_order' => 20,
        ]);

        $this->tarpRental = GozaRentalItem::factory()->create([
            'item_role' => GozaRentalItemRole::TarpTent->value,
            'bundled_rental_item_id' => $this->screenRental->id,
            'name' => 'タープテント',
            'unit_price' => 5000,
            'unit_pack_size' => 1,
            'unit_label' => '張',
            'display_order' => 10,
        ]);

        $this->weightSetRental = GozaRentalItem::factory()->create([
            'item_role' => GozaRentalItemRole::Weight->value,
            'name' => 'ウエイト（4個セット）',
            'unit_price' => 1000,
            'unit_pack_size' => 4,
            'unit_label' => 'セット',
            'display_order' => 30,
        ]);
    }

    public function test_guest_is_redirected_and_authenticated_roles_can_download_pdf(): void
    {
        $url = route('goza.applications.export-pdf', ['festival_edition_id' => $this->edition->id]);

        $this->get($url)->assertRedirect(route('login'));

        foreach ([$this->viewer, $this->staff, $this->admin] as $user) {
            $res = $this->actingAs($user)->get($url);
            $res->assertStatus(200);
            $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF-', (string) $res->getContent());
        }
    }

    public function test_applications_pdf_preserves_page_margins_and_filters_and_aggregates_equipment_totals(): void
    {
        $vendorA = Vendor::factory()->create([
            'name' => 'やきそば甲商店',
            'contact_person' => '山田 太郎',
            'contact' => '090-1111-2222',
        ]);
        $vendorB = Vendor::factory()->create([
            'name' => '雑貨乙ワークス',
            'contact_person' => '佐藤 花子',
            'contact' => '090-3333-4444',
        ]);

        // 1. 出店決定・現地調理（タープ2張＋三方幕セット込2枚＋ウエイト2セット=実数8個）
        $appA = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorA->id,
            'application_code' => 'GZ-2026-0001',
            'status' => GozaApplicationStatus::Approved->value,
            'food_hygiene_type' => GozaFoodHygieneType::OnsiteCooking->value,
            'fire_usage_type' => GozaFireUsageType::Fire->value,
            'needs_three_side_screen' => true,
            'total_booth_units' => 1.5,
            'total_fee' => 22000,
            'consultation_memo' => '水道近く希望',
        ]);
        $appA->lines()->create([
            'booth_category' => GozaBoothCategory::FoodOnsiteCooking->value,
            'booth_units' => 1.5,
            'unit_fee' => 12000,
            'subtotal_fee' => 18000,
        ]);
        $appA->equipments()->createMany([
            [
                'goza_rental_item_id' => $this->tarpRental->id,
                'requested_qty' => 2,
                'bundled_qty' => 0,
                'unit_price' => 5000,
                'unit_pack_size' => 1,
                'unit_label' => '張',
                'subtotal_fee' => 10000,
            ],
            [
                'goza_rental_item_id' => $this->screenRental->id,
                'requested_qty' => 2,
                'bundled_qty' => 2,
                'unit_price' => 1000,
                'unit_pack_size' => 1,
                'unit_label' => '枚',
                'subtotal_fee' => 0,
            ],
            [
                'goza_rental_item_id' => $this->weightSetRental->id,
                'requested_qty' => 2,
                'bundled_qty' => 0,
                'unit_price' => 1000,
                'unit_pack_size' => 4,
                'unit_label' => 'セット',
                'subtotal_fee' => 2000,
            ],
        ]);

        // 2. 出店決定・一般雑貨（ウエイト1セット=実数4個）
        $appB = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorB->id,
            'application_code' => 'GZ-2026-0002',
            'status' => GozaApplicationStatus::Approved->value,
            'food_hygiene_type' => GozaFoodHygieneType::None->value,
            'fire_usage_type' => GozaFireUsageType::None->value,
            'total_booth_units' => 1.0,
            'total_fee' => 6000,
            'consultation_memo' => '日陰希望',
        ]);
        $appB->lines()->create([
            'booth_category' => GozaBoothCategory::General->value,
            'booth_units' => 1.0,
            'unit_fee' => 5000,
            'subtotal_fee' => 5000,
        ]);
        $appB->equipments()->create([
            'goza_rental_item_id' => $this->weightSetRental->id,
            'requested_qty' => 1,
            'bundled_qty' => 0,
            'unit_price' => 1000,
            'unit_pack_size' => 4,
            'unit_label' => 'セット',
            'subtotal_fee' => 1000,
        ]);

        // 3. 受付済（除外確認用）
        $appC = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => Vendor::factory()->create(['name' => '未承認テスト店'])->id,
            'application_code' => 'GZ-2026-0003',
            'status' => GozaApplicationStatus::Received->value,
            'total_booth_units' => 1.0,
            'total_fee' => 10000,
        ]);
        $appC->equipments()->create([
            'goza_rental_item_id' => $this->tarpRental->id,
            'requested_qty' => 5,
            'bundled_qty' => 0,
            'unit_price' => 5000,
            'unit_pack_size' => 1,
            'unit_label' => '張',
            'subtotal_fee' => 25000,
        ]);

        /** @var DownloadGozaApplicationsPdfAction $action */
        $action = app(DownloadGozaApplicationsPdfAction::class);

        // status=approved で絞り込んだ場合
        $approvedFilter = GozaApplicationFilterDTO::fromArray([
            'festival_edition_id' => $this->edition->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $viewData = $action->buildViewData($approvedFilter, true);

        $this->assertCount(2, $viewData['applications']);
        $this->assertSame(2, $viewData['summary']['total_count']);
        $this->assertSame(2.5, $viewData['summary']['total_booth_units']);
        $this->assertSame(28000, $viewData['summary']['total_fee_sum']);
        $this->assertContains('審査状況: 出店決定', $viewData['filterLabels']);

        $equipSummaries = collect($viewData['equipmentSummaries'])->keyBy('goza_rental_item_id');
        // タープテント: appA の 2張のみ（appCの5張は除外）
        $this->assertSame(1, $equipSummaries->get($this->tarpRental->id)['application_count']);
        $this->assertSame(2, $equipSummaries->get($this->tarpRental->id)['total_requested_qty']);
        $this->assertSame(2, $equipSummaries->get($this->tarpRental->id)['total_physical_qty']);
        // 三方幕: セット込2枚
        $this->assertSame(2, $equipSummaries->get($this->screenRental->id)['total_bundled_qty']);
        // ウエイト（4個セット）: appA(2) + appB(1) = 3セット / 実数換算 12個
        $this->assertSame(2, $equipSummaries->get($this->weightSetRental->id)['application_count']);
        $this->assertSame(3, $equipSummaries->get($this->weightSetRental->id)['total_requested_qty']);
        $this->assertSame(12, $equipSummaries->get($this->weightSetRental->id)['total_physical_qty']);

        // 店舗種類・検索キーワード絞り込みの検証
        $foodSearchFilter = GozaApplicationFilterDTO::fromArray([
            'festival_edition_id' => $this->edition->id,
            'booth_category' => GozaBoothCategory::FoodOnsiteCooking->value,
            'search' => 'やきそば甲',
        ]);
        $foodData = $action->buildViewData($foodSearchFilter, false);
        $this->assertCount(1, $foodData['applications']);
        $this->assertSame($appA->id, $foodData['applications']->first()->id);

        // DomPDF ページ余白の検証
        $dompdf = $action->renderDompdf($approvedFilter, true);
        $pageStyles = $dompdf->getCss()->get_page_styles();
        $this->assertGreaterThan(0, (float) $pageStyles['base']->margin_top);

        // レンダリングHTMLにおける機密マスク検証（viewer vs admin）
        $viewerHtml = view('pdf.goza_applications', $action->buildViewData($approvedFilter, false) + ['japaneseFontPath' => ''])->render();
        $this->assertStringNotContainsString('090-1111-2222', $viewerHtml);
        $this->assertStringNotContainsString('水道近く希望', $viewerHtml);

        $adminHtml = view('pdf.goza_applications', $action->buildViewData($approvedFilter, true) + ['japaneseFontPath' => ''])->render();
        $this->assertStringContainsString('090-1111-2222', $adminHtml);
        $this->assertStringContainsString('水道近く希望', $adminHtml);
        $this->assertStringContainsString('希望貸出機材 合計サマリー', $adminHtml);
    }

    public function test_applications_index_renders_pdf_export_button_with_active_filters(): void
    {
        $res = $this->actingAs($this->admin)->get(route('goza.applications.index', [
            'festival_edition_id' => $this->edition->id,
            'status' => GozaApplicationStatus::Approved->value,
            'search' => 'テスト',
        ]));

        $res->assertStatus(200);
        $res->assertSee('申込一覧PDF');
        $expectedPdfUrl = route('goza.applications.export-pdf', [
            'festival_edition_id' => $this->edition->id,
            'status' => GozaApplicationStatus::Approved->value,
            'search' => 'テスト',
        ]);
        $res->assertSee($expectedPdfUrl, escape: true);
    }
}
