<?php

namespace Tests\Feature;

use App\Actions\Goza\DownloadGozaRosterPdfAction;
use App\DTOs\Goza\GozaRosterFilterDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaMemberType;
use App\Enums\Goza\GozaRentalItemRole;
use App\Enums\SiteMapType;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaRentalItem;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GozaRosterTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $operator;

    protected User $viewer;

    protected User $inactive;

    protected FestivalEdition $edition;

    protected GozaRentalItem $tarpRental;

    protected GozaRentalItem $screenRental;

    protected GozaRentalItem $weightSetRental;

    protected GozaRentalItem $inactiveUnusedRental;

    protected GozaRentalItem $inactiveUsedRental;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->inactive = User::factory()->create(['role' => 'admin', 'is_active' => false]);

        $this->edition = FestivalEdition::factory()->create([
            'year' => 2026,
            'edition_number' => 34,
            'name' => '第34回 2026',
            'status' => 'open',
        ]);

        $this->screenRental = GozaRentalItem::factory()->create([
            'item_role' => GozaRentalItemRole::Screen->value,
            'name' => '三方幕',
            'unit_price' => 1000,
            'unit_pack_size' => 1,
            'unit_label' => '枚',
            'is_active' => true,
            'display_order' => 20,
        ]);

        $this->tarpRental = GozaRentalItem::factory()->create([
            'item_role' => GozaRentalItemRole::TarpTent->value,
            'bundled_rental_item_id' => $this->screenRental->id,
            'name' => 'タープテント',
            'unit_price' => 5000,
            'unit_pack_size' => 1,
            'unit_label' => '張',
            'is_active' => true,
            'display_order' => 10,
        ]);

        $this->weightSetRental = GozaRentalItem::factory()->create([
            'item_role' => GozaRentalItemRole::Weight->value,
            'name' => 'ウエイト4個セット',
            'unit_price' => 1000,
            'unit_pack_size' => 4,
            'unit_label' => 'セット',
            'is_active' => true,
            'display_order' => 30,
        ]);

        $this->inactiveUnusedRental = GozaRentalItem::factory()->create([
            'item_role' => GozaRentalItemRole::Other->value,
            'name' => '旧貸出品未使用',
            'unit_price' => 500,
            'unit_pack_size' => 1,
            'unit_label' => '個',
            'is_active' => false,
            'display_order' => 40,
        ]);

        $this->inactiveUsedRental = GozaRentalItem::factory()->create([
            'item_role' => GozaRentalItemRole::Other->value,
            'name' => '旧貸出品使用済',
            'unit_price' => 800,
            'unit_pack_size' => 1,
            'unit_label' => '台',
            'is_active' => false,
            'display_order' => 50,
        ]);
    }

    public function test_auth_and_role_access_for_web_and_pdf(): void
    {
        $indexUrl = route('goza.roster.index', ['festival_edition_id' => $this->edition->id]);
        $pdfUrl = route('goza.roster.export-pdf', ['festival_edition_id' => $this->edition->id]);

        $this->get($indexUrl)->assertRedirect(route('login'));
        $this->get($pdfUrl)->assertRedirect(route('login'));

        $this->actingAs($this->inactive)->get($indexUrl)->assertStatus(403);
        $this->actingAs($this->inactive)->get($pdfUrl)->assertStatus(403);

        foreach ([$this->admin, $this->operator, $this->viewer] as $user) {
            $this->actingAs($user)->get($indexUrl)->assertOk();

            $pdfRes = $this->actingAs($user)->get($pdfUrl);
            $pdfRes->assertOk();
            $this->assertSame('application/pdf', $pdfRes->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());
        }
    }

    public function test_default_shows_only_approved_and_status_filter_switches_correctly(): void
    {
        $approvedVendor = Vendor::factory()->create(['name' => '承認済ストア']);
        $receivedVendor = Vendor::factory()->create(['name' => '受付済ストア']);
        $rejectedVendor = Vendor::factory()->create(['name' => '落選ストア']);

        GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $approvedVendor->id,
            'application_code' => 'GZ-2026-0001',
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $receivedVendor->id,
            'application_code' => 'GZ-2026-0002',
            'status' => GozaApplicationStatus::Received->value,
        ]);
        GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $rejectedVendor->id,
            'application_code' => 'GZ-2026-0003',
            'status' => GozaApplicationStatus::Rejected->value,
        ]);

        // デフォルト: 出店決定のみ
        $defaultRes = $this->actingAs($this->admin)->get(route('goza.roster.index', [
            'festival_edition_id' => $this->edition->id,
        ]));
        $defaultRes->assertOk();
        $defaultRes->assertSee('承認済ストア');
        $defaultRes->assertDontSee('受付済ストア');
        $defaultRes->assertDontSee('落選ストア');

        // status=all: 全ステータス表示
        $allRes = $this->actingAs($this->admin)->get(route('goza.roster.index', [
            'festival_edition_id' => $this->edition->id,
            'status' => GozaRosterFilterDTO::STATUS_ALL,
        ]));
        $allRes->assertOk();
        $allRes->assertSee('承認済ストア');
        $allRes->assertSee('受付済ストア');
        $allRes->assertSee('落選ストア');

        // status=received: 受付済のみ
        $receivedRes = $this->actingAs($this->admin)->get(route('goza.roster.index', [
            'festival_edition_id' => $this->edition->id,
            'status' => GozaApplicationStatus::Received->value,
        ]));
        $receivedRes->assertOk();
        $receivedRes->assertDontSee('承認済ストア');
        $receivedRes->assertSee('受付済ストア');
        $receivedRes->assertDontSee('落選ストア');
    }

    public function test_renders_exact_columns_totals_dynamic_rentals_and_strict_booth_name_rules(): void
    {
        $vendorA = Vendor::factory()->create([
            'name' => 'アルファやきそば店',
            'member_type' => GozaMemberType::Member->value,
            'contact' => '090-1111-2222',
            'contact_person' => '山田 太郎',
        ]);
        $vendorB = Vendor::factory()->create([
            'name' => 'ベータ雑貨店',
            'member_type' => GozaMemberType::General->value,
            'contact' => '090-3333-4444',
            'contact_person' => '佐藤 花子',
        ]);

        // ブースマスター名称（複数・重複排除検証 + 白地図コードが混入しないこと検証）
        $masterA1 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorA->id,
            'category' => BoothFacilityCategory::GozaOutdoorCooking,
            'name' => '鉄板ブース東',
        ]);
        BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorA->id,
            'category' => BoothFacilityCategory::GozaOutdoorCooking,
            'name' => '鉄板ブース東', // 重複
        ]);
        BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorA->id,
            'category' => BoothFacilityCategory::GozaCookedFood,
            'name' => 'ドリンクコーナー',
        ]);

        // 白地図配置コード A01 があってもブース名列に混入しないこと
        $baseMap = SiteBaseMap::factory()->create();
        $siteMap = SiteMap::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $baseMap->id,
            'map_type' => SiteMapType::BoothFacility,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $masterA1->id,
            'code' => 'A01',
        ]);

        // vendorB は name=null のブースマスターのみ（vendor.name にフォールバックせず '—' となること）
        BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorB->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods,
            'name' => null,
        ]);

        $appA = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorA->id,
            'application_code' => 'GZ-2026-0001',
            'member_type' => GozaMemberType::Member->value,
            'status' => GozaApplicationStatus::Approved->value,
            'total_booth_units' => 1.5,
            'booth_fee_subtotal' => 5000,
            'rental_fee_subtotal' => 12000,
            'fee_adjustment' => -1000,
            'adjustment_reason' => '特例割引',
            'total_fee' => 16000,
        ]);
        $appA->lines()->create([
            'booth_category' => GozaBoothCategory::FoodOnsiteCooking->value,
            'booth_units' => 1.5,
            'unit_fee' => 6000,
            'subtotal_fee' => 5000,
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

        $appB = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorB->id,
            'application_code' => 'GZ-2026-0002',
            'member_type' => GozaMemberType::General->value,
            'status' => GozaApplicationStatus::Approved->value,
            'total_booth_units' => 1.0,
            'booth_fee_subtotal' => 5000,
            'rental_fee_subtotal' => 1800,
            'fee_adjustment' => 0,
            'total_fee' => 6800,
        ]);
        $appB->lines()->create([
            'booth_category' => GozaBoothCategory::General->value,
            'booth_units' => 1.0,
            'unit_fee' => 5000,
            'subtotal_fee' => 5000,
        ]);
        $appB->equipments()->createMany([
            [
                'goza_rental_item_id' => $this->weightSetRental->id,
                'requested_qty' => 1,
                'bundled_qty' => 0,
                'unit_price' => 1000,
                'unit_pack_size' => 4,
                'unit_label' => 'セット',
                'subtotal_fee' => 1000,
            ],
            [
                'goza_rental_item_id' => $this->inactiveUsedRental->id,
                'requested_qty' => 1,
                'bundled_qty' => 0,
                'unit_price' => 800,
                'unit_pack_size' => 1,
                'unit_label' => '台',
                'subtotal_fee' => 800,
            ],
        ]);

        $res = $this->actingAs($this->admin)->get(route('goza.roster.index', [
            'festival_edition_id' => $this->edition->id,
        ]));

        $res->assertOk();
        $html = $res->getContent();

        // 基本列内容
        $res->assertSee('アルファやきそば店');
        $res->assertSee('ベータ雑貨店');
        $res->assertSee('加盟店');
        $res->assertSee('一般');
        $res->assertSee('鉄板ブース東 / ドリンクコーナー');
        $res->assertSee('090-1111-2222');
        $res->assertSee('山田 太郎');
        $res->assertSee('090-3333-4444');
        $res->assertSee('佐藤 花子');

        // ブース名セルにコマ番号 A01 が混入しないこと、区分列に店舗種類ラベル（食品（現地調理）等）が出ないこと
        preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $html, $tbodyMatches);
        $this->assertNotEmpty($tbodyMatches);
        $this->assertStringNotContainsString('A01', $tbodyMatches[1]);
        $tbodyWithoutDataAttr = preg_replace('/data-application="[^"]*"/s', '', $tbodyMatches[1]) ?? '';
        $this->assertStringNotContainsString('食品（現地調理）', $tbodyWithoutDataAttr);

        // 動的貸出機材列: 有効3品目 + 実績あり非アクティブ品目が表示され、未使用非アクティブ品目は非表示
        $res->assertSee('タープテント');
        $res->assertSee('三方幕');
        $res->assertSee('ウエイト4個セット');
        $res->assertSee('旧貸出品使用済');
        $res->assertDontSee('旧貸出品未使用');
        $res->assertSee('内セット2');

        // 金額・特例調整・合計行（tfoot）検証
        $res->assertSee('調整 ¥-1,000');
        preg_match('/<tfoot[^>]*>(.*?)<\/tfoot>/s', $html, $tfootMatches);
        $this->assertNotEmpty($tfootMatches);
        $tfoot = $tfootMatches[1];
        $this->assertStringContainsString('合計（2 件）', $tfoot);
        $this->assertStringContainsString('2.5', $tfoot);
        $this->assertStringContainsString('実数12', $tfoot); // ウエイト4個セット (2+1)*4=12
        $this->assertStringContainsString('¥10,000', $tfoot); // 出店料小計合計
        $this->assertStringContainsString('¥13,800', $tfoot); // レンタル機材小計合計
        $this->assertStringContainsString('¥22,800', $tfoot); // 合計金額総合計

        // スクリプト・モーダルDOM・PDFリンク
        $this->assertMatchesRegularExpression('/goza-roster-[A-Za-z0-9_-]+\.js/', $html);
        $res->assertSee('id="modal-goza-roster-detail"', false);
        $res->assertSee('一覧PDF出力');

        // CSP準拠検証（子レコード描画済の状態でインライン <script> / style= / on*= が無いこと）
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
    }

    public function test_filter_by_member_type_search_by_booth_name_and_sort(): void
    {
        $vendorA = Vendor::factory()->create(['name' => 'あいうえお店', 'member_type' => GozaMemberType::Member->value]);
        $vendorB = Vendor::factory()->create(['name' => 'かきくけこ店', 'member_type' => GozaMemberType::General->value]);

        BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorA->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods,
            'name' => 'ユニークブース名甲',
        ]);
        BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorB->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods,
            'name' => null,
        ]);

        GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorA->id,
            'application_code' => 'GZ-2026-0001',
            'member_type' => GozaMemberType::Member->value,
            'status' => GozaApplicationStatus::Approved->value,
            'total_fee' => 5000,
        ]);
        GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendorB->id,
            'application_code' => 'GZ-2026-0002',
            'member_type' => GozaMemberType::General->value,
            'status' => GozaApplicationStatus::Approved->value,
            'total_fee' => 15000,
        ]);

        // 区分フィルタ
        $memberRes = $this->actingAs($this->admin)->get(route('goza.roster.index', [
            'festival_edition_id' => $this->edition->id,
            'member_type' => GozaMemberType::Member->value,
        ]));
        $memberRes->assertOk();
        $memberRes->assertSee('あいうえお店');
        $memberRes->assertDontSee('かきくけこ店');

        // ブース名検索
        $boothSearchRes = $this->actingAs($this->admin)->get(route('goza.roster.index', [
            'festival_edition_id' => $this->edition->id,
            'search' => 'ユニークブース名甲',
        ]));
        $boothSearchRes->assertOk();
        $boothSearchRes->assertSee('あいうえお店');
        $boothSearchRes->assertDontSee('かきくけこ店');

        // 合計金額降順ソート
        $sortRes = $this->actingAs($this->admin)->get(route('goza.roster.index', [
            'festival_edition_id' => $this->edition->id,
            'sort' => 'total_fee',
            'direction' => 'desc',
        ]));
        $sortRes->assertOk();
        $sortRes->assertSeeInOrder(['かきくけこ店', 'あいうえお店']);

        // ブース名ソート（空欄 '—' は降順でも末尾）
        $boothSortDescRes = $this->actingAs($this->admin)->get(route('goza.roster.index', [
            'festival_edition_id' => $this->edition->id,
            'sort' => 'booth_name',
            'direction' => 'desc',
        ]));
        $boothSortDescRes->assertOk();
        $boothSortDescRes->assertSeeInOrder(['あいうえお店', 'かきくけこ店']);
    }

    public function test_viewer_masks_sensitive_fields_and_blocks_indirect_phone_search(): void
    {
        $vendor = Vendor::factory()->create([
            'name' => 'シークレット屋台',
            'contact' => '080-9999-8888',
            'contact_person' => '極秘代表者',
        ]);
        GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendor->id,
            'application_code' => 'GZ-2026-0001',
            'status' => GozaApplicationStatus::Approved->value,
        ]);

        // Web HTML & 詳細モーダル JSON ペイロード内マスク検証
        $viewerRes = $this->actingAs($this->viewer)->get(route('goza.roster.index', [
            'festival_edition_id' => $this->edition->id,
        ]));
        $viewerRes->assertOk();
        $viewerRes->assertSee('シークレット屋台');
        $viewerRes->assertSee('非公開');
        $viewerRes->assertDontSee('080-9999-8888');
        $viewerRes->assertDontSee('極秘代表者');

        // viewer から電話番号・代表者名で検索してもヒットしないこと
        $phoneSearchRes = $this->actingAs($this->viewer)->get(route('goza.roster.index', [
            'festival_edition_id' => $this->edition->id,
            'search' => '080-9999-8888',
        ]));
        $phoneSearchRes->assertOk();
        $phoneSearchRes->assertDontSee('シークレット屋台');

        $repSearchRes = $this->actingAs($this->viewer)->get(route('goza.roster.index', [
            'festival_edition_id' => $this->edition->id,
            'search' => '極秘代表者',
        ]));
        $repSearchRes->assertOk();
        $repSearchRes->assertDontSee('シークレット屋台');

        // admin からは電話番号検索でヒットすること
        $adminSearchRes = $this->actingAs($this->admin)->get(route('goza.roster.index', [
            'festival_edition_id' => $this->edition->id,
            'search' => '080-9999-8888',
        ]));
        $adminSearchRes->assertOk();
        $adminSearchRes->assertSee('シークレット屋台');

        // PDF HTML のマスク検証
        /** @var DownloadGozaRosterPdfAction $action */
        $action = app(DownloadGozaRosterPdfAction::class);
        $filter = GozaRosterFilterDTO::fromArray(['festival_edition_id' => $this->edition->id]);

        $viewerPdfHtml = view('pdf.goza_roster', $action->buildViewData($filter, false) + ['japaneseFontPath' => ''])->render();
        $this->assertStringNotContainsString('080-9999-8888', $viewerPdfHtml);
        $this->assertStringNotContainsString('極秘代表者', $viewerPdfHtml);
        $this->assertStringContainsString('非公開', $viewerPdfHtml);

        $adminPdfHtml = view('pdf.goza_roster', $action->buildViewData($filter, true) + ['japaneseFontPath' => ''])->render();
        $this->assertStringContainsString('080-9999-8888', $adminPdfHtml);
        $this->assertStringContainsString('極秘代表者', $adminPdfHtml);
    }

    public function test_pdf_preserves_page_margins_and_uses_tbody_total_row(): void
    {
        $vendor = Vendor::factory()->create([
            'name' => 'PDFテスト出店者',
            'contact' => '045-123-4567',
            'contact_person' => '試験 太郎',
        ]);
        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendor->id,
            'application_code' => 'GZ-2026-0001',
            'status' => GozaApplicationStatus::Approved->value,
            'total_booth_units' => 1.0,
            'booth_fee_subtotal' => 5000,
            'rental_fee_subtotal' => 5000,
            'total_fee' => 10000,
        ]);
        $app->equipments()->create([
            'goza_rental_item_id' => $this->tarpRental->id,
            'requested_qty' => 1,
            'bundled_qty' => 0,
            'unit_price' => 5000,
            'unit_pack_size' => 1,
            'unit_label' => '張',
            'subtotal_fee' => 5000,
        ]);

        /** @var DownloadGozaRosterPdfAction $action */
        $action = app(DownloadGozaRosterPdfAction::class);
        $filter = GozaRosterFilterDTO::fromArray(['festival_edition_id' => $this->edition->id]);

        $pdfHtml = view('pdf.goza_roster', $action->buildViewData($filter, true) + ['japaneseFontPath' => ''])->render();
        $this->assertStringNotContainsString('<colgroup', $pdfHtml);
        $this->assertStringNotContainsString('<tfoot', $pdfHtml);
        $this->assertStringContainsString('class="total-row"', $pdfHtml);

        $dompdf = $action->renderDompdf($filter, true);
        $pageStyles = $dompdf->getCss()->get_page_styles();
        $this->assertGreaterThan(0, (float) $pageStyles['base']->margin_top);
    }
}
