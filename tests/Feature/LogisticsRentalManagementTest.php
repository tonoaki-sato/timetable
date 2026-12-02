<?php

namespace Tests\Feature;

use App\Actions\Rental\DownloadRentalOrderPdfAction;
use App\Enums\EquipmentCategory;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\RentalLineType;
use App\Enums\RentalOrderStatus;
use App\Models\Equipment;
use App\Models\EquipmentRentalPrice;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaRentalItem;
use App\Models\RentalOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogisticsRentalManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected User $viewer;

    protected FestivalEdition $edition;

    protected Equipment $tent;

    protected Equipment $table;

    protected Equipment $chair;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->edition = FestivalEdition::factory()->create([
            'year' => 2026,
            'edition_number' => 50,
            'name' => '第50回テスト開催',
        ]);

        $this->tent = Equipment::factory()->rental()->create([
            'code' => 'pipe_tent_15x2',
            'name' => 'パイプテント【天幕カラー】',
            'specification' => '1.5k×2k',
            'category' => EquipmentCategory::PipeTent->value,
            'unit' => '張',
            'display_order' => 10,
        ]);
        EquipmentRentalPrice::create([
            'equipment_id' => $this->tent->id,
            'unit_price' => 8000,
            'revised_at' => '2026-06-01',
            'note' => '2026年基準見積単価',
            'created_by' => $this->operator->id,
        ]);

        $this->table = Equipment::factory()->rental()->create([
            'code' => 'goza_table',
            'name' => 'ベニヤテーブル',
            'specification' => '1800×600 H700',
            'category' => EquipmentCategory::GozaTable->value,
            'unit' => '台',
            'display_order' => 20,
        ]);
        EquipmentRentalPrice::create([
            'equipment_id' => $this->table->id,
            'unit_price' => 1500,
            'revised_at' => '2026-06-01',
            'note' => '2026年基準見積単価',
            'created_by' => $this->operator->id,
        ]);

        $this->chair = Equipment::factory()->rental()->create([
            'code' => 'goza_chair',
            'name' => '折りたたみイス',
            'category' => EquipmentCategory::GozaChair->value,
            'unit' => '脚',
            'display_order' => 30,
        ]);
    }

    public function test_index_renders_with_modals_vite_script_and_master_initialization(): void
    {
        $response = $this->actingAs($this->operator)
            ->get(route('logistics.rentals.index', ['festival_edition_id' => $this->edition->id]));

        $response->assertStatus(200);
        $response->assertSee('レンタル資機材 数量・レンタル料');
        $response->assertSee('id="modal-rental-line-detail"', false);
        $response->assertSee('id="modal-rental-order-meta"', false);
        $response->assertSee('id="modal-rental-add-equipment"', false);
        $response->assertSee('id="modal-rental-expense-form"', false);

        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/logistics-rentals(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);

        // マスター未登録一括追加
        $this->post(route('logistics.rentals.initialize'), [
            'festival_edition_id' => $this->edition->id,
        ])->assertRedirect(route('logistics.rentals.index', ['festival_edition_id' => $this->edition->id]));

        $order = RentalOrder::where('festival_edition_id', $this->edition->id)->firstOrFail();
        $this->assertSame(3, $order->lines()->count());
        $this->assertDatabaseHas('rental_order_lines', [
            'rental_order_id' => $order->id,
            'equipment_id' => $this->tent->id,
            'unit_price' => 8000,
        ]);
        $this->assertDatabaseHas('rental_order_lines', [
            'rental_order_id' => $order->id,
            'equipment_id' => $this->chair->id,
            'unit_price' => 0,
        ]);
    }

    public function test_bulk_save_expenses_discounts_and_variable_tax_calculation(): void
    {
        $this->actingAs($this->operator);

        $this->post(route('logistics.rentals.initialize'), [
            'festival_edition_id' => $this->edition->id,
        ]);

        $order = RentalOrder::where('festival_edition_id', $this->edition->id)->firstOrFail();
        $tentLine = $order->lines()->where('equipment_id', $this->tent->id)->firstOrFail();
        $tableLine = $order->lines()->where('equipment_id', $this->table->id)->firstOrFail();

        // 数量・単価を一括保存 (テント 10張×8000=80000, テーブル 5台×1500=7500 → 計 87500)
        $this->post(route('logistics.rentals.lines.bulk-save'), [
            'festival_edition_id' => $this->edition->id,
            'lines' => [
                ['id' => $tentLine->id, 'quantity' => 10, 'goza_quantity' => 0, 'unit_price' => 8000, 'notes' => '本部・ステージ'],
                ['id' => $tableLine->id, 'quantity' => 5, 'goza_quantity' => 0, 'unit_price' => 1500, 'notes' => '受付用'],
            ],
        ])->assertRedirect(route('logistics.rentals.index', ['festival_edition_id' => $this->edition->id]));

        // 諸経費を追加 (+15,000円)
        $this->post(route('logistics.rentals.lines.store'), [
            'festival_edition_id' => $this->edition->id,
            'line_type' => RentalLineType::Expense->value,
            'name' => '運搬・搬入出費',
            'quantity' => 1,
            'unit' => '式',
            'unit_price' => 15000,
            'notes' => '2トン車往復',
        ])->assertRedirect();

        // 値引き行を追加 (正数 2450 を渡しても自動で -2450 に正規化されること)
        $this->post(route('logistics.rentals.lines.store'), [
            'festival_edition_id' => $this->edition->id,
            'line_type' => RentalLineType::Discount->value,
            'name' => '特別値引き',
            'quantity' => 1,
            'unit' => '式',
            'unit_price' => 2450,
            'notes' => '端数調整',
        ])->assertRedirect();

        // 消費税率を 8.0% へ変更し端数切り捨て検証
        // 税抜合計 = 87500 + 15000 - 2450 = 100050
        // 税8% = floor(100050 * 0.08) = floor(8004.0) = 8004, 税込 = 108054
        // 更に端数確認のため、税率を 8.5% に設定: floor(100050 * 0.085) = floor(8504.25) = 8504
        $this->put(route('logistics.rentals.order.update'), [
            'festival_edition_id' => $this->edition->id,
            'vendor_name' => '株式会社オーバーカム',
            'status' => RentalOrderStatus::Quoted->value,
            'tax_rate' => 8.5,
            'notes' => '見積番号 Q-2026-01',
        ])->assertRedirect();

        $res = $this->get(route('logistics.rentals.index', ['festival_edition_id' => $this->edition->id]));
        $res->assertStatus(200);
        $res->assertSee('¥87,500');
        $res->assertSee('¥12,550');
        $res->assertSee('¥100,050');
        $res->assertSee('¥8,504');
        $res->assertSee('¥108,554');
        $res->assertSee('見積取得済');
    }

    public function test_snapshot_protects_existing_order_when_master_price_changes_until_explicit_apply(): void
    {
        $this->actingAs($this->operator);

        $this->post(route('logistics.rentals.initialize'), [
            'festival_edition_id' => $this->edition->id,
        ]);

        $order = RentalOrder::where('festival_edition_id', $this->edition->id)->firstOrFail();
        $tentLine = $order->lines()->where('equipment_id', $this->tent->id)->firstOrFail();
        $tentLine->update(['quantity' => 5]);

        // マスター側の単価を 8000 -> 9200 へ改定
        $this->put(route('equipments.update', $this->tent), [
            'name' => $this->tent->name,
            'specification' => $this->tent->specification,
            'type' => 'rental',
            'checkout_rule' => 'leader_only',
            'unit' => '張',
            'rental_unit_price' => 9200,
            'rental_price_revised_at' => '2026-09-20',
            'rental_price_revision_note' => '期中値上げ',
        ])->assertRedirect();

        // スナップショット保護により、既存の開催回次単価は 8000 のまま維持されること
        $tentLine->refresh();
        $this->assertSame(8000, $tentLine->unit_price);
        $this->assertTrue($tentLine->hasMasterPriceDrift());

        $viewRes = $this->get(route('logistics.rentals.index', ['festival_edition_id' => $this->edition->id]));
        $viewRes->assertSee('現行マスター: ¥9,200');

        // 明示的に「現行マスター単価を反映」を実行した場合のみ更新されること
        $this->post(route('logistics.rentals.apply-master-prices'), [
            'festival_edition_id' => $this->edition->id,
        ])->assertRedirect();

        $tentLine->refresh();
        $this->assertSame(9200, $tentLine->unit_price);
        $this->assertFalse($tentLine->hasMasterPriceDrift());
    }

    public function test_sync_goza_quantities_updates_goza_quantity_without_overwriting_base_quantity(): void
    {
        $this->actingAs($this->operator);

        $tableRentalItem = GozaRentalItem::factory()->create([
            'equipment_id' => $this->table->id,
            'name' => '机（ベニヤテーブル）',
            'unit_price' => 2000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
        ]);

        // 確定申込を2件登録（計5台）＋未審査申込（除外されるべき3台）
        $app1 = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $app1->equipments()->create([
            'goza_rental_item_id' => $tableRentalItem->id,
            'requested_qty' => 2,
            'unit_price' => 2000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
            'subtotal_fee' => 4000,
        ]);
        $app2 = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $app2->equipments()->create([
            'goza_rental_item_id' => $tableRentalItem->id,
            'requested_qty' => 3,
            'unit_price' => 2000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
            'subtotal_fee' => 6000,
        ]);
        $pendingApp = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'status' => GozaApplicationStatus::Reviewing->value,
        ]);
        $pendingApp->equipments()->create([
            'goza_rental_item_id' => $tableRentalItem->id,
            'requested_qty' => 3,
            'unit_price' => 2000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
            'subtotal_fee' => 6000,
        ]);

        // 事前に運営分としてベニヤテーブル 4台を登録しておく
        $order = RentalOrder::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_name' => '株式会社オーバーカム',
            'status' => RentalOrderStatus::Draft->value,
            'tax_rate' => 10.0,
        ]);
        $tableLine = $order->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->table->id,
            'name' => $this->table->name,
            'unit' => $this->table->unit,
            'quantity' => 4,
            'goza_quantity' => 0,
            'unit_price' => 1500,
            'display_order' => 10,
        ]);

        // ござ市確定数を取込
        $this->post(route('logistics.rentals.sync-goza'), [
            'festival_edition_id' => $this->edition->id,
        ])->assertRedirect();

        $tableLine->refresh();
        $this->assertSame(4, $tableLine->quantity); // 運営分が保持されること
        $this->assertSame(5, $tableLine->goza_quantity); // approved 合計のみ反映されること
        $this->assertSame(9, $tableLine->total_quantity);
        $this->assertSame(13500, $tableLine->subtotal);
    }

    public function test_clone_from_edition_supports_current_master_and_keep_source_modes(): void
    {
        $this->actingAs($this->operator);

        $pastEdition = FestivalEdition::factory()->create([
            'year' => 2025,
            'edition_number' => 49,
            'name' => '第49回過去開催',
        ]);
        $pastOrder = RentalOrder::create([
            'festival_edition_id' => $pastEdition->id,
            'vendor_name' => '株式会社オーバーカム',
            'status' => RentalOrderStatus::Confirmed->value,
            'tax_rate' => 10.0,
            'notes' => '2025年メモ',
        ]);
        $pastOrder->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->tent->id,
            'name' => $this->tent->name,
            'unit' => '張',
            'quantity' => 8,
            'goza_quantity' => 3, // コピー先では0へリセットされるべき
            'unit_price' => 6500, // 2025年単価（現行マスターは 8000）
            'display_order' => 10,
        ]);
        $pastOrder->lines()->create([
            'line_type' => RentalLineType::Expense->value,
            'equipment_id' => null,
            'name' => '運搬費',
            'unit' => '式',
            'quantity' => 1,
            'goza_quantity' => 0,
            'unit_price' => 10000,
            'display_order' => 20,
        ]);

        // 1. current_master モードでコピー
        $this->post(route('logistics.rentals.clone-edition'), [
            'festival_edition_id' => $this->edition->id,
            'source_edition_id' => $pastEdition->id,
            'price_mode' => 'current_master',
            'include_expenses' => '1',
            'overwrite' => '0',
        ])->assertRedirect();

        $newOrder = RentalOrder::where('festival_edition_id', $this->edition->id)->firstOrFail();
        $this->assertSame(RentalOrderStatus::Draft->value, $newOrder->status);
        $clonedTent = $newOrder->lines()->where('equipment_id', $this->tent->id)->firstOrFail();
        $this->assertSame(8, $clonedTent->quantity);
        $this->assertSame(0, $clonedTent->goza_quantity);
        $this->assertSame(8000, $clonedTent->unit_price);
        $this->assertSame(1, $newOrder->lines()->where('line_type', RentalLineType::Expense->value)->count());

        // 2. 既存明細ありで overwrite=0 はバリデーションエラー
        $this->post(route('logistics.rentals.clone-edition'), [
            'festival_edition_id' => $this->edition->id,
            'source_edition_id' => $pastEdition->id,
            'price_mode' => 'keep_source',
            'include_expenses' => '0',
            'overwrite' => '0',
        ])->assertSessionHasErrors('overwrite');

        // 3. keep_source + overwrite=1 + include_expenses=0
        $this->post(route('logistics.rentals.clone-edition'), [
            'festival_edition_id' => $this->edition->id,
            'source_edition_id' => $pastEdition->id,
            'price_mode' => 'keep_source',
            'include_expenses' => '0',
            'overwrite' => '1',
        ])->assertRedirect();

        $newOrder->refresh();
        $keptTent = $newOrder->lines()->where('equipment_id', $this->tent->id)->firstOrFail();
        $this->assertSame(6500, $keptTent->unit_price);
        $this->assertSame(0, $newOrder->lines()->where('line_type', RentalLineType::Expense->value)->count());
    }

    public function test_csv_and_pdf_exports_are_valid_and_preserve_dompdf_page_margins(): void
    {
        $this->actingAs($this->viewer);

        $order = RentalOrder::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_name' => '株式会社オーバーカム',
            'status' => RentalOrderStatus::Ordered->value,
            'tax_rate' => 10.0,
        ]);
        $order->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->tent->id,
            'name' => '=DANGEROUS_TENT',
            'unit' => '張',
            'quantity' => 3,
            'goza_quantity' => 1,
            'unit_price' => 8000,
            'notes' => '+FORMULA_NOTE',
            'display_order' => 10,
        ]);
        $order->lines()->create([
            'line_type' => RentalLineType::Expense->value,
            'equipment_id' => null,
            'name' => '運搬費',
            'unit' => '式',
            'quantity' => 1,
            'goza_quantity' => 0,
            'unit_price' => 5000,
            'display_order' => 20,
        ]);

        // CSV 出力（viewer も閲覧・出力可）
        $csvRes = $this->get(route('logistics.rentals.export-csv', ['festival_edition_id' => $this->edition->id]));
        $csvRes->assertStatus(200);
        $csv = $csvRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=DANGEROUS_TENT", $csv);
        $this->assertStringContainsString("'+FORMULA_NOTE", $csv);
        $this->assertStringContainsString('32000', $csv);
        $this->assertStringContainsString('40700', $csv);

        // PDF 出力
        $pdfRes = $this->get(route('logistics.rentals.export-pdf', ['festival_edition_id' => $this->edition->id]));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        // DomPDF ページ余白が0にリセットされず維持されていることを検証
        $dompdf = app(DownloadRentalOrderPdfAction::class)->renderDompdf($this->edition);
        $basePageStyle = $dompdf->getCss()->get_page_styles()['base'] ?? null;
        $this->assertNotNull($basePageStyle);
        $this->assertGreaterThan(0, (float) $basePageStyle->margin_top);
    }

    public function test_equipment_deletion_preserves_historical_rental_order_line_snapshot(): void
    {
        $order = RentalOrder::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_name' => '株式会社オーバーカム',
            'status' => RentalOrderStatus::Confirmed->value,
            'tax_rate' => 10.0,
        ]);
        $line = $order->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->tent->id,
            'name' => $this->tent->name,
            'unit' => '張',
            'quantity' => 6,
            'goza_quantity' => 0,
            'unit_price' => 8000,
            'display_order' => 10,
        ]);

        $this->actingAs($this->operator)
            ->delete(route('equipments.destroy', $this->tent))
            ->assertRedirect(route('equipments.index'));

        $this->assertDatabaseHas('rental_order_lines', [
            'id' => $line->id,
            'equipment_id' => null,
            'name' => 'パイプテント【天幕カラー】',
            'unit_price' => 8000,
        ]);
    }

    public function test_viewer_and_staff_cannot_mutate_rental_orders(): void
    {
        $staffUser = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        foreach ([$this->viewer, $staffUser] as $user) {
            $this->actingAs($user);

            $this->get(route('logistics.rentals.index', ['festival_edition_id' => $this->edition->id]))
                ->assertStatus(200);

            $this->put(route('logistics.rentals.order.update'), [
                'festival_edition_id' => $this->edition->id,
                'vendor_name' => '不正更新',
                'status' => 'draft',
                'tax_rate' => 10.0,
            ])->assertForbidden();

            $this->post(route('logistics.rentals.initialize'), [
                'festival_edition_id' => $this->edition->id,
            ])->assertForbidden();

            $this->post(route('logistics.rentals.sync-goza'), [
                'festival_edition_id' => $this->edition->id,
            ])->assertForbidden();
        }
    }
}
