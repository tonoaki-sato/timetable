<?php

namespace Tests\Feature;

use App\Actions\Rental\DownloadRentalBreakdownPdfAction;
use App\Enums\BoothFacilityCategory;
use App\Enums\EquipmentType;
use App\Enums\ParticipationDay;
use App\Enums\PdfReportKey;
use App\Enums\RentalBreakdownAggregationMode;
use App\Enums\RentalBreakdownDisplayMode;
use App\Enums\RentalLineType;
use App\Enums\UserRole;
use App\Models\BoothFacilityMaster;
use App\Models\BoothFacilityMasterEquipment;
use App\Models\EditionPdfSnapshot;
use App\Models\Equipment;
use App\Models\EquipmentRentalPrice;
use App\Models\FestivalEdition;
use App\Models\RentalBreakdownGroup;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
use App\Models\User;
use App\Models\Vendor;
use App\Services\PdfService;
use App\Services\Rental\RentalBreakdownGroupManager;
use App\Services\Rental\RentalBreakdownService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EquipmentRentalBreakdownTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $viewer;

    protected FestivalEdition $edition;

    protected Equipment $tent;

    protected Equipment $table;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);
        $this->viewer = User::factory()->create([
            'role' => UserRole::Viewer->value,
            'is_active' => true,
        ]);
        $this->edition = FestivalEdition::factory()->create([
            'year' => 2026,
            'name' => '第34回 テストまつり',
        ]);

        $this->tent = Equipment::factory()->create([
            'name' => 'パイプテント',
            'specification' => '1.5k×2k',
            'type' => EquipmentType::Rental->value,
            'unit' => '張',
        ]);
        EquipmentRentalPrice::create([
            'equipment_id' => $this->tent->id,
            'unit_price' => 8000,
            'revised_at' => '2026-10-01',
        ]);

        $this->table = Equipment::factory()->create([
            'name' => 'ベニヤテーブル',
            'specification' => '1800×600',
            'type' => EquipmentType::Rental->value,
            'unit' => '台',
        ]);
        EquipmentRentalPrice::create([
            'equipment_id' => $this->table->id,
            'unit_price' => 1200,
            'revised_at' => '2026-10-01',
        ]);
    }

    public function test_group_crud_duplicate_validation_reorder_and_viewer_rbac(): void
    {
        $booth = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'name' => '企業ブースA',
            'category' => BoothFacilityCategory::CorporateBooth->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);

        // viewerはグループ作成不可
        $this->actingAs($this->viewer)->post(route('equipments.rentals.breakdown.groups.store'), [
            'festival_edition_id' => $this->edition->id,
            'name' => '閲覧者不可グループ',
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
        ])->assertForbidden();

        // グループA作成（ブース所属・個別表示フラグとカスタム見出し含む）
        $this->actingAs($this->admin)->post(route('equipments.rentals.breakdown.groups.store'), [
            'festival_edition_id' => $this->edition->id,
            'sub_label' => '◆企業',
            'name' => '北川駐車場',
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
            'aggregation_mode' => RentalBreakdownAggregationMode::Sum->value,
            'show_summary_column' => 1,
            'is_visible' => 1,
            'items' => [
                [
                    'booth_facility_master_id' => $booth->id,
                    'is_visible' => 0,
                    'custom_header_top' => 'カスタム出展者',
                    'custom_header_bottom' => 'カスタムブース名',
                ],
            ],
        ])->assertRedirect(route('equipments.rentals.breakdown', ['festival_edition_id' => $this->edition->id]));

        $createdGroup = RentalBreakdownGroup::where('name', '北川駐車場')->firstOrFail();
        $pivot = $createdGroup->boothFacilityMasters()->firstOrFail()->pivot;
        $this->assertFalse((bool) $pivot->is_visible);
        $this->assertSame('カスタム出展者', $pivot->custom_header_top);
        $this->assertSame('カスタムブース名', $pivot->custom_header_bottom);

        // 別グループへの同一ブース二重所属を拒否
        $this->actingAs($this->admin)->post(route('equipments.rentals.breakdown.groups.store'), [
            'festival_edition_id' => $this->edition->id,
            'name' => '重複テスト',
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
            'items' => [
                ['booth_facility_master_id' => $booth->id],
            ],
        ])->assertSessionHasErrors('items');

        // ござ市自動対象グループ作成 & 重複拒否
        $this->actingAs($this->admin)->post(route('equipments.rentals.breakdown.groups.store'), [
            'festival_edition_id' => $this->edition->id,
            'sub_label' => '※ござ市',
            'name' => '出店者用貸与品',
            'display_mode' => RentalBreakdownDisplayMode::Aggregate->value,
            'aggregation_mode' => RentalBreakdownAggregationMode::PeakDay->value,
            'auto_include_goza' => 1,
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post(route('equipments.rentals.breakdown.groups.store'), [
            'festival_edition_id' => $this->edition->id,
            'name' => 'ござ市重複',
            'display_mode' => RentalBreakdownDisplayMode::Aggregate->value,
            'auto_include_goza' => 1,
        ])->assertSessionHasErrors('auto_include_goza');

        // 並び替え
        $groups = RentalBreakdownGroup::where('festival_edition_id', $this->edition->id)->ordered()->get();
        $this->assertCount(2, $groups);

        $this->actingAs($this->admin)->postJson(route('equipments.rentals.breakdown.groups.reorder'), [
            'festival_edition_id' => $this->edition->id,
            'group_ids' => [$groups[1]->id, $groups[0]->id],
        ])->assertOk()->assertJson(['success' => true]);

        $reorderedIds = RentalBreakdownGroup::where('festival_edition_id', $this->edition->id)->ordered()->pluck('id')->all();
        $this->assertSame([$groups[1]->id, $groups[0]->id], $reorderedIds);

        // viewerは閲覧・PDF出力可
        $this->actingAs($this->viewer)->get(route('equipments.rentals.breakdown', [
            'festival_edition_id' => $this->edition->id,
        ]))->assertOk();

        $this->actingAs($this->viewer)->get(route('equipments.rentals.breakdown.pdf', [
            'festival_edition_id' => $this->edition->id,
        ]))->assertOk();
    }

    public function test_breakdown_page_renders_strict_csp_assets_modals_and_alerts(): void
    {
        $order = RentalOrder::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_name' => '株式会社テスト',
            'tax_rate' => 10.0,
        ]);
        RentalOrderLine::create([
            'rental_order_id' => $order->id,
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->tent->id,
            'name' => $this->tent->name,
            'unit' => '張',
            'quantity' => 5,
            'unit_price' => 8000,
            'display_order' => 10,
        ]);
        RentalOrderLine::create([
            'rental_order_id' => $order->id,
            'line_type' => RentalLineType::Expense->value,
            'name' => '運搬費',
            'unit' => '回',
            'quantity' => 1,
            'unit_price' => 30000,
            'display_order' => 20,
        ]);
        RentalOrderLine::create([
            'rental_order_id' => $order->id,
            'line_type' => RentalLineType::Overhead->value,
            'name' => '営業経費',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => 0,
            'rate' => 10.0,
            'display_order' => 30,
        ]);
        RentalOrderLine::create([
            'rental_order_id' => $order->id,
            'line_type' => RentalLineType::Discount->value,
            'name' => '特別値引き',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => -5000,
            'display_order' => 40,
        ]);

        $assigned = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'name' => '割当済ブース',
            'category' => BoothFacilityCategory::CorporateBooth->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create([
            'booth_facility_master_id' => $assigned->id,
            'equipment_id' => $this->tent->id,
            'quantity' => 2,
        ]);

        $unassigned = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'name' => '未割当ブースX',
            'category' => BoothFacilityCategory::SpecialEvent->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create([
            'booth_facility_master_id' => $unassigned->id,
            'equipment_id' => $this->table->id,
            'quantity' => 3,
        ]);

        $group = RentalBreakdownGroup::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'sub_label' => '◆企業',
            'name' => '北川駐車場',
        ]);
        $group->boothFacilityMasters()->attach([$assigned->id => ['display_order' => 10]]);

        $response = $this->actingAs($this->admin)->get(route('equipments.rentals.breakdown', [
            'festival_edition_id' => $this->edition->id,
        ]));

        $response->assertOk();
        $response->assertSee('レンタル資機材 数量・レンタル料内訳表');
        $response->assertSee('equipment-rental-breakdown', false);
        $response->assertSee('modal-breakdown-group-manager', false);
        $response->assertSee('modal-breakdown-group-form', false);
        $response->assertSee('max-w-6xl', false);
        $response->assertSee('h-[90vh]', false);
        $response->assertSee('group-items-workspace', false);
        $response->assertSee('group-selected-items-section', false);
        $response->assertSee('group-selected-items-list', false);
        $response->assertSee('btn-download-breakdown-pdf', false);
        $response->assertSee('data-pdf-download="1"', false);
        $response->assertSee('breakdown-pdf-download-status', false);
        $response->assertSee('w-max', false);
        $response->assertSee('data-fixed-col="name"', false);
        $response->assertSee('data-fixed-col="spec"', false);
        $response->assertSee('data-col-header="top"', false);
        $response->assertSee('data-col-header="bottom"', false);
        $response->assertSee('data-col-part="qty"', false);
        $response->assertSee('data-col-part="amt"', false);
        $response->assertSee('draggable="true"', false);
        $response->assertSee('drag-handle', false);
        $response->assertSee('左端のハンドル（⋮⋮）をドラッグして並び替え');
        $response->assertDontSee('btn-group-move-up', false);
        $response->assertDontSee('btn-group-move-down', false);
        $response->assertDontSee('↑/↓ ボタンで即時並び替え');
        $response->assertSee('未割当ブースX');
        $response->assertSee('発注5 / 内訳2');

        $html = (string) $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);

        // viewer にはグループ設定モーダルおよび DnD 属性が出力されないこと
        $this->actingAs($this->viewer)->get(route('equipments.rentals.breakdown', [
            'festival_edition_id' => $this->edition->id,
        ]))
            ->assertOk()
            ->assertDontSee('modal-breakdown-group-manager', false)
            ->assertDontSee('draggable="true"', false);
    }

    public function test_breakdown_pdf_downloads_with_margins_and_multiple_pages(): void
    {
        $order = RentalOrder::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_name' => '株式会社テスト',
            'tax_rate' => 10.0,
        ]);
        RentalOrderLine::create([
            'rental_order_id' => $order->id,
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->tent->id,
            'name' => $this->tent->name,
            'unit' => '張',
            'quantity' => 6,
            'unit_price' => 8000,
            'display_order' => 10,
        ]);

        $group = RentalBreakdownGroup::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'sub_label' => '◆特設',
            'name' => '多列テスト',
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
            'show_summary_column' => true,
        ]);

        $attach = [];
        for ($i = 1; $i <= 6; $i++) {
            $b = BoothFacilityMaster::create([
                'festival_edition_id' => $this->edition->id,
                'name' => "ブース{$i}",
                'category' => BoothFacilityCategory::SpecialEvent->value,
                'participation_days' => ParticipationDay::Both->value,
            ]);
            BoothFacilityMasterEquipment::create([
                'booth_facility_master_id' => $b->id,
                'equipment_id' => $this->tent->id,
                'quantity' => 1,
            ]);
            $attach[$b->id] = ['display_order' => $i * 10];
        }
        $group->boothFacilityMasters()->attach($attach);

        $response = $this->actingAs($this->admin)->get(route('equipments.rentals.breakdown.pdf', [
            'festival_edition_id' => $this->edition->id,
        ]));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());

        $dompdf = app(DownloadRentalBreakdownPdfAction::class)->renderDompdf($this->edition);
        $this->assertGreaterThan(0, $dompdf->getCss()->get_page_styles()['base']->margin_top);
        $this->assertGreaterThanOrEqual(1, $dompdf->getCanvas()->get_page_count());

        $pageDataList = app(DownloadRentalBreakdownPdfAction::class)->buildPageViewDataList($this->edition);
        $this->assertNotEmpty($pageDataList);

        $pdfHtml = view('pdf.rental_breakdown', array_merge($pageDataList[0], [
            'japaneseFontPath' => app(PdfService::class)->getJapaneseFontPath(),
        ]))->render();
        $this->assertStringContainsString('.pdf-page-1 table.matrix-table th.col-p1-name', $pdfHtml);
        $this->assertStringContainsString('.pdf-page-1 table.matrix-table th.col-dyn-qty-0', $pdfHtml);
        $this->assertStringContainsString('.pdf-page-1 table.matrix-table th.col-dyn-amt-0', $pdfHtml);
        $this->assertStringNotContainsString('table-layout: fixed', $pdfHtml);
        $this->assertStringNotContainsString('<colgroup', $pdfHtml);
    }

    public function test_breakdown_pdf_multi_page_uses_single_japanese_font_without_blank_pages(): void
    {
        $order = RentalOrder::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_name' => '株式会社テストリース',
            'tax_rate' => 10.0,
        ]);

        $equipments = [];
        for ($r = 1; $r <= 28; $r++) {
            $eq = Equipment::factory()->create([
                'name' => "レンタル資機材品目{$r}",
                'specification' => '1800×900',
                'type' => EquipmentType::Rental->value,
                'unit' => '台',
            ]);
            EquipmentRentalPrice::create([
                'equipment_id' => $eq->id,
                'unit_price' => 2500,
                'revised_at' => '2026-10-01',
            ]);
            RentalOrderLine::create([
                'rental_order_id' => $order->id,
                'line_type' => RentalLineType::Equipment->value,
                'equipment_id' => $eq->id,
                'name' => $eq->name,
                'unit' => '台',
                'quantity' => 10,
                'unit_price' => 2500,
                'display_order' => $r * 10,
            ]);
            $equipments[] = $eq;
        }

        $group = RentalBreakdownGroup::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'sub_label' => '◆特設',
            'name' => '大規模多列テスト',
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
            'show_summary_column' => true,
        ]);

        $attach = [];
        for ($i = 1; $i <= 52; $i++) {
            $booth = BoothFacilityMaster::create([
                'festival_edition_id' => $this->edition->id,
                'name' => "ブース設備{$i}",
                'category' => BoothFacilityCategory::SpecialEvent->value,
                'participation_days' => ParticipationDay::Both->value,
            ]);
            BoothFacilityMasterEquipment::create([
                'booth_facility_master_id' => $booth->id,
                'equipment_id' => $equipments[$i % count($equipments)]->id,
                'quantity' => 1,
            ]);
            $attach[$booth->id] = ['display_order' => $i * 10];
        }
        $group->boothFacilityMasters()->attach($attach);

        $action = app(DownloadRentalBreakdownPdfAction::class);
        $expectedPageCount = count($action->buildPageViewDataList($this->edition));
        $this->assertGreaterThanOrEqual(4, $expectedPageCount);

        $response = $this->actingAs($this->admin)->get(route('equipments.rentals.breakdown.pdf', [
            'festival_edition_id' => $this->edition->id,
        ]));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());

        $dompdf = $action->renderDompdf($this->edition);
        $this->assertGreaterThan(0, $dompdf->getCss()->get_page_styles()['base']->margin_top);
        $this->assertSame($expectedPageCount, $dompdf->getCanvas()->get_page_count());

        $fontKeys = array_keys($dompdf->getCanvas()->get_cpdf()->fonts);
        $japaneseFontKeys = array_values(array_filter(
            $fontKeys,
            static fn (string $key): bool => str_contains(strtolower($key), 'japanesefont')
        ));
        $this->assertCount(1, $japaneseFontKeys);
        $this->assertStringNotContainsString('bold', strtolower($japaneseFontKeys[0]));
    }

    public function test_breakdown_editor_payload_includes_vendor_name_and_pdf_respects_hidden_item_and_custom_labels(): void
    {
        $vendor = Vendor::factory()->create(['name' => '聖隷横浜病院']);
        $boothA = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'name' => '健康相談窓口',
            'vendor_id' => $vendor->id,
            'category' => BoothFacilityCategory::CorporateBooth->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create([
            'booth_facility_master_id' => $boothA->id,
            'equipment_id' => $this->tent->id,
            'quantity' => 2,
        ]);

        $boothHidden = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'name' => '隠しブース',
            'category' => BoothFacilityCategory::CorporateBooth->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create([
            'booth_facility_master_id' => $boothHidden->id,
            'equipment_id' => $this->tent->id,
            'quantity' => 3,
        ]);

        $group = RentalBreakdownGroup::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'sub_label' => '◆企業',
            'name' => 'テスト群',
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
            'show_summary_column' => true,
        ]);
        $group->boothFacilityMasters()->attach([
            $boothA->id => [
                'display_order' => 10,
                'is_visible' => true,
                'custom_header_top' => '表示1段目',
                'custom_header_bottom' => '表示2段目',
            ],
            $boothHidden->id => [
                'display_order' => 20,
                'is_visible' => false,
                'custom_header_top' => '非表示見出し1',
                'custom_header_bottom' => '非表示見出し2',
            ],
        ]);

        $pageResponse = $this->actingAs($this->admin)->get(route('equipments.rentals.breakdown', [
            'festival_edition_id' => $this->edition->id,
        ]));
        $pageResponse->assertOk();
        $pageResponse->assertSee('聖隷横浜病院', false);
        $pageResponse->assertSee('表示1段目');
        $pageResponse->assertSee('表示2段目');
        $pageResponse->assertSee('うち1件非表示');

        // マトリクス表本体には非表示アイテムの個別列見出しが出力されないこと（編集モーダルのpayloadには保持される）
        $fullHtml = (string) $pageResponse->getContent();
        preg_match('/<table id="breakdown-matrix-table".*?<\/table>/s', $fullHtml, $tableMatch);
        $this->assertNotEmpty($tableMatch);
        $this->assertStringContainsString('表示1段目', $tableMatch[0]);
        $this->assertStringNotContainsString('非表示見出し1', $tableMatch[0]);

        $action = app(DownloadRentalBreakdownPdfAction::class);
        $pageDataList = $action->buildPageViewDataList($this->edition);
        $pdfHtml = view('pdf.rental_breakdown', array_merge($pageDataList[0], [
            'japaneseFontPath' => app(PdfService::class)->getJapaneseFontPath(),
        ]))->render();
        $this->assertStringContainsString('表示1段目', $pdfHtml);
        $this->assertStringContainsString('表示2段目', $pdfHtml);
        $this->assertStringNotContainsString('非表示見出し1', $pdfHtml);
        // グループ計列には 2 + 3 = 5張 × 8,000円 = 40,000円 が計上される
        $this->assertStringContainsString('40,000', $pdfHtml);
    }

    public function test_group_item_reordering_updates_display_order_and_matrix_and_pdf_column_order(): void
    {
        $makeBooth = function (string $name, int $qty): BoothFacilityMaster {
            $booth = BoothFacilityMaster::create([
                'festival_edition_id' => $this->edition->id,
                'name' => $name,
                'category' => BoothFacilityCategory::SpecialEvent->value,
                'participation_days' => ParticipationDay::Both->value,
            ]);
            BoothFacilityMasterEquipment::create([
                'booth_facility_master_id' => $booth->id,
                'equipment_id' => $this->tent->id,
                'quantity' => $qty,
            ]);

            return $booth;
        };

        $boothA = $makeBooth('並び順ブースA', 1);
        $boothB = $makeBooth('並び順ブースB', 2);
        $boothC = $makeBooth('並び順ブースC', 3);

        // 初期登録: [A, B, C]
        $this->actingAs($this->admin)->post(route('equipments.rentals.breakdown.groups.store'), [
            'festival_edition_id' => $this->edition->id,
            'sub_label' => '◆並替',
            'name' => '順序検証群',
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
            'show_summary_column' => 0,
            'is_visible' => 1,
            'items' => [
                ['booth_facility_master_id' => $boothA->id, 'is_visible' => 1, 'custom_header_top' => '見出しA'],
                ['booth_facility_master_id' => $boothB->id, 'is_visible' => 1, 'custom_header_top' => '見出しB'],
                ['booth_facility_master_id' => $boothC->id, 'is_visible' => 1, 'custom_header_top' => '見出しC'],
            ],
        ])->assertRedirect(route('equipments.rentals.breakdown', ['festival_edition_id' => $this->edition->id]));

        $group = RentalBreakdownGroup::where('name', '順序検証群')->firstOrFail();

        // 並び替え更新: [C, A, B]
        $this->actingAs($this->admin)->put(route('equipments.rentals.breakdown.groups.update', $group), [
            'sub_label' => '◆並替',
            'name' => '順序検証群',
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
            'show_summary_column' => 0,
            'is_visible' => 1,
            'items' => [
                ['booth_facility_master_id' => $boothC->id, 'is_visible' => 1, 'custom_header_top' => '見出しC', 'custom_header_bottom' => '下段C'],
                ['booth_facility_master_id' => $boothA->id, 'is_visible' => 1, 'custom_header_top' => '見出しA', 'custom_header_bottom' => '下段A'],
                ['booth_facility_master_id' => $boothB->id, 'is_visible' => 1, 'custom_header_top' => '見出しB', 'custom_header_bottom' => '下段B'],
            ],
        ])->assertRedirect(route('equipments.rentals.breakdown', ['festival_edition_id' => $this->edition->id]));

        // DBのdisplay_order検証
        $freshGroup = RentalBreakdownGroup::with('boothFacilityMasters')->findOrFail($group->id);
        $orderedPairs = $freshGroup->boothFacilityMasters
            ->map(static fn (BoothFacilityMaster $m): array => [
                'id' => (int) $m->id,
                'order' => (int) $m->pivot->display_order,
                'top' => (string) $m->pivot->custom_header_top,
            ])
            ->values()
            ->all();
        $this->assertSame([
            ['id' => $boothC->id, 'order' => 10, 'top' => '見出しC'],
            ['id' => $boothA->id, 'order' => 20, 'top' => '見出しA'],
            ['id' => $boothB->id, 'order' => 30, 'top' => '見出しB'],
        ], $orderedPairs);

        // エディタpayloadの順序検証
        $payload = app(RentalBreakdownGroupManager::class)->getEditorPayload($this->edition);
        $payloadGroup = collect($payload['groups'])->firstWhere('id', $group->id);
        $this->assertSame(
            [$boothC->id, $boothA->id, $boothB->id],
            array_column($payloadGroup['items'], 'booth_facility_master_id')
        );

        // マトリクス列順検証
        $matrix = app(RentalBreakdownService::class)->buildMatrix($this->edition);
        $this->assertSame(
            ['見出しC', '見出しA', '見出しB'],
            array_map(static fn ($col): string => $col->headerTop, $matrix->columns)
        );

        // Web画面表本体での出現順検証
        $html = (string) $this->actingAs($this->admin)->get(route('equipments.rentals.breakdown', [
            'festival_edition_id' => $this->edition->id,
        ]))->assertOk()->getContent();
        preg_match('/<table id="breakdown-matrix-table".*?<\/table>/s', $html, $tableMatch);
        $this->assertNotEmpty($tableMatch);
        $posC = strpos($tableMatch[0], '見出しC');
        $posA = strpos($tableMatch[0], '見出しA');
        $posB = strpos($tableMatch[0], '見出しB');
        $this->assertIsInt($posC);
        $this->assertIsInt($posA);
        $this->assertIsInt($posB);
        $this->assertTrue($posC < $posA && $posA < $posB);

        // PDF HTMLでの出現順検証
        $pageDataList = app(DownloadRentalBreakdownPdfAction::class)->buildPageViewDataList($this->edition);
        $pdfHtml = view('pdf.rental_breakdown', array_merge($pageDataList[0], [
            'japaneseFontPath' => app(PdfService::class)->getJapaneseFontPath(),
        ]))->render();
        $pdfPosC = strpos($pdfHtml, '見出しC');
        $pdfPosA = strpos($pdfHtml, '見出しA');
        $pdfPosB = strpos($pdfHtml, '見出しB');
        $this->assertIsInt($pdfPosC);
        $this->assertIsInt($pdfPosA);
        $this->assertIsInt($pdfPosB);
        $this->assertTrue($pdfPosC < $pdfPosA && $pdfPosA < $pdfPosB);
    }

    public function test_pdf_report_center_lists_and_snapshots_rental_order_breakdown(): void
    {
        Storage::fake('local');

        $this->actingAs($this->admin)->get(route('pdf-reports.index', [
            'festival_edition_id' => $this->edition->id,
        ]))
            ->assertOk()
            ->assertSee(PdfReportKey::RentalOrderBreakdown->label());

        $response = $this->actingAs($this->admin)->post(route('pdf-reports.snapshots.store'), [
            'festival_edition_id' => $this->edition->id,
            'report_key' => PdfReportKey::RentalOrderBreakdown->value,
            'version_label' => '内訳表テスト確定版',
        ]);

        $response->assertRedirect(route('pdf-reports.index', [
            'festival_edition_id' => $this->edition->id,
            'tab' => 'snapshots',
        ]));

        $snapshot = EditionPdfSnapshot::where('report_key', PdfReportKey::RentalOrderBreakdown->value)->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($snapshot->storage_path));
        $this->assertStringStartsWith('%PDF-', (string) Storage::disk('local')->get($snapshot->storage_path));
    }
}
