<?php

namespace Tests\Feature;

use App\Actions\Rental\DownloadRentalOrderPdfAction;
use App\Enums\RentalLineType;
use App\Models\Equipment;
use App\Models\EquipmentRentalPrice;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Models\RentalOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentRentalManagementTest extends TestCase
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
            'unit' => '張',
        ]);
        EquipmentRentalPrice::create([
            'equipment_id' => $this->tent->id,
            'unit_price' => 8000,
            'revised_at' => '2026-06-01',
            'notes' => '2026年基準見積単価',
            'created_by' => $this->operator->id,
        ]);

        $this->table = Equipment::factory()->rental()->create([
            'code' => 'goza_table',
            'name' => 'ベニヤテーブル',
            'specification' => '1800×600 H700',
            'unit' => '台',
        ]);
        EquipmentRentalPrice::create([
            'equipment_id' => $this->table->id,
            'unit_price' => 1500,
            'revised_at' => '2026-06-01',
            'notes' => '2026年基準見積単価',
            'created_by' => $this->operator->id,
        ]);

        $this->chair = Equipment::factory()->rental()->create([
            'code' => 'goza_chair',
            'name' => '折りたたみイス',
            'unit' => '脚',
        ]);
    }

    public function test_index_renders_with_modals_vite_script_and_master_initialization(): void
    {
        $response = $this->actingAs($this->operator)
            ->get(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]));

        $response->assertStatus(200);
        $response->assertSee('レンタル資機材 数量・レンタル料');
        $response->assertSee('id="modal-rental-line-detail"', false);
        $response->assertSee('id="modal-rental-order-meta"', false);
        $response->assertSee('id="modal-rental-add-equipment"', false);
        $response->assertSee('id="modal-rental-edit-equipment"', false);
        $response->assertSee('id="modal-rental-expense-form"', false);
        $response->assertSee('id="btn-open-add-overhead-line"', false);
        $response->assertSee('id="expense-overhead-fields"', false);
        $response->assertSee('営業経費(10%)を追加');
        $response->assertSee('年次必要数から数量を取込');

        // 廃止済みステータスおよび古いござ市文言が一切表示されないこと
        $response->assertDontSee('運営分＋ござ市分');
        $response->assertDontSee('ござ市確定数を取込');
        $response->assertDontSee('試算中');
        $response->assertDontSee('見積取得済');
        $response->assertDontSee('発注済');
        $response->assertDontSee('実績確定');
        $response->assertDontSee('id="rental_order_status"', false);

        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/equipment-rentals(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);

        // マスター未登録一括追加
        $this->post(route('equipments.rentals.initialize'), [
            'festival_edition_id' => $this->edition->id,
        ])->assertRedirect(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]));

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

        // 労務費等行も登録して両テーブルの行描画・DnD・CSP を検証する
        $order->lines()->create([
            'line_type' => RentalLineType::Expense->value,
            'name' => '運搬費',
            'unit' => '回',
            'quantity' => 1,
            'unit_price' => 15000,
            'display_order' => 10,
        ]);

        // 行が描画された状態でも CSP 違反要素がないこと、編集ボタン・未保存バッジ・KPI・DnD DOM が存在すること
        $afterRes = $this->get(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]));
        $afterRes->assertStatus(200);
        $afterRes->assertSee('id="rental-unsaved-badge"', false);
        $afterRes->assertSee('btn-edit-equipment-line', false);
        $afterRes->assertSee('id="kpi-rental-subtotal-excl-tax"', false);
        $afterRes->assertSee('id="kpi-rental-tax-amount"', false);
        $afterRes->assertSee('id="kpi-rental-equipment-subtotal"', false);
        $afterRes->assertSee('id="kpi-rental-ordered-count"', false);
        $afterRes->assertSee('id="kpi-rental-total-qty"', false);
        $afterRes->assertSee('data-can-reorder="1"', false);
        $afterRes->assertSee('draggable="true"', false);
        $afterRes->assertSee('rental-drag-handle', false);
        $afterRes->assertDontSee('btn-move-line-up', false);
        $afterRes->assertDontSee('btn-move-line-down', false);
        $afterHtml = (string) $afterRes->getContent();
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $afterHtml);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $afterHtml);
    }

    public function test_bulk_save_expenses_discounts_and_variable_tax_calculation(): void
    {
        $this->actingAs($this->operator);

        $this->post(route('equipments.rentals.initialize'), [
            'festival_edition_id' => $this->edition->id,
        ]);

        $order = RentalOrder::where('festival_edition_id', $this->edition->id)->firstOrFail();
        $tentLine = $order->lines()->where('equipment_id', $this->tent->id)->firstOrFail();
        $tableLine = $order->lines()->where('equipment_id', $this->table->id)->firstOrFail();

        // 数量・単価を一括保存 (テント 10張×8000=80000, テーブル 5台×1500=7500 → 計 87500)
        $this->post(route('equipments.rentals.lines.bulk-save'), [
            'festival_edition_id' => $this->edition->id,
            'lines' => [
                ['id' => $tentLine->id, 'quantity' => 10, 'unit_price' => 8000, 'notes' => '本部・ステージ'],
                ['id' => $tableLine->id, 'quantity' => 5, 'unit_price' => 1500, 'notes' => '受付用'],
            ],
        ])->assertRedirect(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]));

        // 労務費等を追加 (+15,000円)
        $this->post(route('equipments.rentals.lines.store'), [
            'festival_edition_id' => $this->edition->id,
            'line_type' => RentalLineType::Expense->value,
            'name' => '運搬・搬入出費',
            'quantity' => 1,
            'unit' => '式',
            'unit_price' => 15000,
            'notes' => '2トン車往復',
        ])->assertRedirect();

        // 営業経費(10%)を追加（対象: 資機材 87500 + 労務費等 15000 = 102500 -> 10250円）
        $this->post(route('equipments.rentals.lines.store'), [
            'festival_edition_id' => $this->edition->id,
            'line_type' => RentalLineType::Overhead->value,
            'name' => '営業経費',
            'rate' => 10,
            'notes' => '資機材費＋労務費等の10%',
        ])->assertRedirect();

        // 値引き行を追加 (正数 2450 を渡しても自動で -2450 に正規化され、営業経費の算定対象外)
        $this->post(route('equipments.rentals.lines.store'), [
            'festival_edition_id' => $this->edition->id,
            'line_type' => RentalLineType::Discount->value,
            'name' => '特別値引き',
            'quantity' => 1,
            'unit' => '式',
            'unit_price' => 2450,
            'notes' => '端数調整',
        ])->assertRedirect();

        // 消費税率を 8.5% へ変更し端数切り捨て検証
        // 税抜合計 = 87500 + 15000 + 10250 - 2450 = 110300
        // 税8.5% = intdiv(110300 * 85, 1000) = 9375, 税込 = 119675
        $this->put(route('equipments.rentals.order.update'), [
            'festival_edition_id' => $this->edition->id,
            'vendor_name' => '株式会社オーバーカム',
            'tax_rate' => 8.5,
            'notes' => '見積番号 Q-2026-01',
        ])->assertRedirect();

        $res = $this->get(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]));
        $res->assertStatus(200);
        $res->assertSee('¥87,500');
        $res->assertSee('¥15,000');
        $res->assertSee('¥10,250');
        $res->assertSee('-¥2,450');
        $res->assertSee('¥110,300');
        $res->assertSee('¥9,375');
        $res->assertSee('¥119,675');
        $res->assertSee('id="kpi-rental-overhead-subtotal"', false);
        $res->assertSee('id="summary-overhead-subtotal"', false);
        $html = (string) $res->getContent();
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
    }

    public function test_overhead_floor_rounding_float_precision_and_recalculation_on_bulk_save(): void
    {
        $this->actingAs($this->operator);

        $order = RentalOrder::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_name' => '株式会社オーバーカム',
            'tax_rate' => 10.0,
        ]);

        // 資機材費: 87,505円、労務費等: 15,000円 -> 合算 102,505円
        $tentLine = $order->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->tent->id,
            'name' => $this->tent->name,
            'unit' => '張',
            'quantity' => 1,
            'unit_price' => 87505,
            'display_order' => 10,
        ]);
        $order->lines()->create([
            'line_type' => RentalLineType::Expense->value,
            'equipment_id' => null,
            'name' => '設営労務費',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => 15000,
            'display_order' => 10,
        ]);
        $overheadLine = $order->lines()->create([
            'line_type' => RentalLineType::Overhead->value,
            'equipment_id' => null,
            'name' => '営業経費',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => 0,
            'rate' => 10.0,
            'display_order' => 20,
        ]);
        $order->lines()->create([
            'line_type' => RentalLineType::Discount->value,
            'equipment_id' => null,
            'name' => '値引き',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => -2450,
            'display_order' => 30,
        ]);

        // floor(102505 * 10%) = 10250（値引き -2450 は対象外）
        // 税抜 = 87505 + 15000 + 10250 - 2450 = 110305, 税10% = 11030, 税込 = 121335
        $res = $this->get(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]));
        $res->assertStatus(200);
        $res->assertSee('¥10,250');
        $res->assertSee('¥110,305');
        $res->assertSee('¥11,030');
        $res->assertSee('¥121,335');

        // 浮動小数点誤差回避検証: ベース 1,000円 × 29% = 290円（float の floor(1000 * 0.29) = 289 にならないこと）
        $this->post(route('equipments.rentals.lines.bulk-save'), [
            'festival_edition_id' => $this->edition->id,
            'lines' => [
                ['id' => $tentLine->id, 'quantity' => 1, 'unit_price' => 1000, 'notes' => ''],
            ],
        ])->assertRedirect();

        $order->lines()->where('line_type', RentalLineType::Expense->value)->delete();
        $order->lines()->where('line_type', RentalLineType::Discount->value)->delete();

        $this->put(route('equipments.rentals.lines.update', $overheadLine), [
            'name' => '営業経費（29%）',
            'rate' => 29,
        ])->assertRedirect();

        $this->assertSame(0, $overheadLine->fresh()->unit_price);
        $this->assertSame(1, $overheadLine->fresh()->quantity);

        $floatRes = $this->get(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]));
        $floatRes->assertStatus(200);
        $floatRes->assertSee('¥290');
        $floatRes->assertSee('¥1,290');
        $floatRes->assertSee('¥129');
        $floatRes->assertSee('¥1,419');

        // 複数定率経費行（10% と 12.5%）を個別算出して合算（1000*10%=100, 1000*12.5%=125 -> 計225）
        $this->post(route('equipments.rentals.lines.store'), [
            'festival_edition_id' => $this->edition->id,
            'line_type' => RentalLineType::Overhead->value,
            'name' => '特別管理費',
            'rate' => 12.5,
        ])->assertRedirect();
        $this->put(route('equipments.rentals.lines.update', $overheadLine), [
            'name' => '営業経費',
            'rate' => 10,
        ])->assertRedirect();

        $multiRes = $this->get(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]));
        $multiRes->assertStatus(200);
        $multiRes->assertSee('¥100');
        $multiRes->assertSee('¥125');
        $multiRes->assertSee('¥225');
        $multiRes->assertSee('¥1,225');
    }

    public function test_overhead_validation_type_switching_and_reordering(): void
    {
        $this->actingAs($this->operator);

        // overhead で rate 未指定はエラー
        $this->post(route('equipments.rentals.lines.store'), [
            'festival_edition_id' => $this->edition->id,
            'line_type' => RentalLineType::Overhead->value,
            'name' => '営業経費',
        ])->assertSessionHasErrors('rate');

        // overhead で rate が 100 超・負数はエラー
        $this->post(route('equipments.rentals.lines.store'), [
            'festival_edition_id' => $this->edition->id,
            'line_type' => RentalLineType::Overhead->value,
            'name' => '営業経費',
            'rate' => 100.5,
        ])->assertSessionHasErrors('rate');

        $this->post(route('equipments.rentals.lines.store'), [
            'festival_edition_id' => $this->edition->id,
            'line_type' => RentalLineType::Overhead->value,
            'name' => '営業経費',
            'rate' => -1,
        ])->assertSessionHasErrors('rate');

        // 労務費等を作成 -> overhead へ切替 -> 再度 expense へ切替
        $this->post(route('equipments.rentals.lines.store'), [
            'festival_edition_id' => $this->edition->id,
            'line_type' => RentalLineType::Expense->value,
            'name' => '運搬費',
            'quantity' => 2,
            'unit' => '台',
            'unit_price' => 5000,
        ])->assertRedirect();

        $order = RentalOrder::where('festival_edition_id', $this->edition->id)->firstOrFail();
        $expLine = $order->lines()->firstOrFail();

        $this->post(route('equipments.rentals.lines.store'), [
            'festival_edition_id' => $this->edition->id,
            'line_type' => RentalLineType::Overhead->value,
            'name' => '営業経費',
            'rate' => 10,
        ])->assertRedirect();

        $overheadLine = $order->lines()->where('line_type', RentalLineType::Overhead->value)->firstOrFail();
        $this->assertSame(10, $expLine->display_order);
        $this->assertSame(20, $overheadLine->display_order);

        // 非資機材行を資機材種別へ変更できないこと
        $this->put(route('equipments.rentals.lines.update', $expLine), [
            'line_type' => RentalLineType::Equipment->value,
            'name' => '不正変更',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => 1000,
        ])->assertSessionHasErrors('line_type');

        // expense -> overhead に種別変更すると quantity=1, unit_price=0, rate=8.5 に正規化
        $this->put(route('equipments.rentals.lines.update', $expLine), [
            'line_type' => RentalLineType::Overhead->value,
            'name' => '管理経費',
            'rate' => 8.5,
        ])->assertRedirect();

        $expLine->refresh();
        $this->assertSame(RentalLineType::Overhead->value, $expLine->line_type);
        $this->assertSame(1, $expLine->quantity);
        $this->assertSame(0, $expLine->unit_price);
        $this->assertSame(8.5, $expLine->rate);

        // overhead -> expense に戻すと rate=null に正規化
        $this->put(route('equipments.rentals.lines.update', $expLine), [
            'line_type' => RentalLineType::Expense->value,
            'name' => '運搬費',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => 12000,
        ])->assertRedirect();

        $expLine->refresh();
        $this->assertSame(RentalLineType::Expense->value, $expLine->line_type);
        $this->assertNull($expLine->rate);
        $this->assertSame(12000, $expLine->unit_price);

        // overhead 行を含む非資機材グループの並び替えが永続化されること
        $this->postJson(route('equipments.rentals.lines.reorder'), [
            'festival_edition_id' => $this->edition->id,
            'group' => 'expense',
            'line_ids' => [$overheadLine->id, $expLine->id],
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertSame(10, $overheadLine->fresh()->display_order);
        $this->assertSame(20, $expLine->fresh()->display_order);
    }

    public function test_snapshot_protects_existing_order_when_master_price_changes_until_explicit_apply(): void
    {
        $this->actingAs($this->operator);

        $this->post(route('equipments.rentals.initialize'), [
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
            'unit' => '張',
            'rental_unit_price' => 9200,
            'rental_price_revised_at' => '2026-09-20',
            'rental_price_revision_note' => '期中値上げ',
        ])->assertRedirect();

        // スナップショット保護により、既存の開催回次単価は 8000 のまま維持されること
        $tentLine->refresh();
        $this->assertSame(8000, $tentLine->unit_price);
        $this->assertTrue($tentLine->hasMasterPriceDrift());

        $viewRes = $this->get(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]));
        $viewRes->assertSee('現行マスター: ¥9,200 を反映');

        // 明示的に「現行マスター単価を反映」を実行した場合のみ更新されること
        $this->post(route('equipments.rentals.apply-master-prices'), [
            'festival_edition_id' => $this->edition->id,
        ])->assertRedirect();

        $tentLine->refresh();
        $this->assertSame(9200, $tentLine->unit_price);
        $this->assertFalse($tentLine->hasMasterPriceDrift());
    }

    public function test_sync_from_requirements_performs_full_sync_preserving_price_notes_and_spot_lines(): void
    {
        $this->actingAs($this->operator);

        // 年次必要数: テント=12, テーブル=0, イス=40
        FestivalEditionEquipment::create([
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->tent->id,
            'required_quantity' => 12,
        ]);
        FestivalEditionEquipment::create([
            'festival_edition_id' => $this->edition->id,
            'equipment_id' => $this->chair->id,
            'required_quantity' => 40,
        ]);

        // 既存明細: テント(数量5, カスタム単価7500, メモ保持対象), テーブル(数量3 -> 0に更新されるべき), スポット品目(非破壊)
        $order = RentalOrder::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_name' => '株式会社オーバーカム',
            'tax_rate' => 10.0,
        ]);
        $tentLine = $order->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->tent->id,
            'name' => $this->tent->name,
            'unit' => '張',
            'quantity' => 5,
            'unit_price' => 7500,
            'notes' => '特別割引単価',
            'display_order' => 10,
        ]);
        $tableLine = $order->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->table->id,
            'name' => $this->table->name,
            'unit' => '台',
            'quantity' => 3,
            'unit_price' => 1500,
            'notes' => '予備',
            'display_order' => 20,
        ]);
        $spotLine = $order->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => null,
            'name' => 'スポット照明',
            'unit' => '灯',
            'quantity' => 4,
            'unit_price' => 2000,
            'notes' => '本部依頼分',
            'display_order' => 30,
        ]);

        // 画面上に過不足バッジ（テント不足 -7 / テーブル余剰 +3）が表示されること
        $indexRes = $this->get(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('不足 -7');
        $indexRes->assertSee('余剰 +3');

        // 同期実行（案A: 完全同期）
        $this->post(route('equipments.rentals.sync-requirements'), [
            'festival_edition_id' => $this->edition->id,
        ])->assertRedirect(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]));

        // テントは数量12へ更新、単価7500と備考は保持
        $tentLine->refresh();
        $this->assertSame(12, $tentLine->quantity);
        $this->assertSame(7500, $tentLine->unit_price);
        $this->assertSame('特別割引単価', $tentLine->notes);

        // テーブルは案Aにより必要数0で上書き、行・単価・備考は保持
        $tableLine->refresh();
        $this->assertSame(0, $tableLine->quantity);
        $this->assertSame(1500, $tableLine->unit_price);
        $this->assertSame('予備', $tableLine->notes);

        // イスは未登録かつ必要数40のため新規追加（単価未設定なので0）
        $this->assertDatabaseHas('rental_order_lines', [
            'rental_order_id' => $order->id,
            'equipment_id' => $this->chair->id,
            'quantity' => 40,
            'unit_price' => 0,
        ]);

        // スポット追加品目は非破壊
        $spotLine->refresh();
        $this->assertSame(4, $spotLine->quantity);
        $this->assertSame(2000, $spotLine->unit_price);
    }

    public function test_edit_spot_equipment_line_and_reorder_reflects_in_csv_and_pdf(): void
    {
        $this->actingAs($this->operator);

        $order = RentalOrder::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_name' => '株式会社オーバーカム',
            'tax_rate' => 10.0,
        ]);
        $lineA = $order->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->tent->id,
            'name' => $this->tent->name,
            'unit' => '張',
            'quantity' => 2,
            'unit_price' => 8000,
            'display_order' => 10,
        ]);
        $lineB = $order->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => null,
            'name' => '仮スポット品目',
            'unit' => '個',
            'quantity' => 1,
            'unit_price' => 3000,
            'display_order' => 20,
        ]);

        // スポット品目の品名・単位・数量・単価・備考を個別編集
        $this->put(route('equipments.rentals.lines.update', $lineB), [
            'line_type' => RentalLineType::Equipment->value,
            'name' => 'LED投光器',
            'unit' => '基',
            'quantity' => 3,
            'unit_price' => 4000,
            'notes' => '夜間撤収用',
        ])->assertRedirect();

        $lineB->refresh();
        $this->assertSame('LED投光器', $lineB->name);
        $this->assertSame('基', $lineB->unit);
        $this->assertSame(3, $lineB->quantity);
        $this->assertSame(4000, $lineB->unit_price);
        $this->assertSame('夜間撤収用', $lineB->notes);

        // 表示順を [lineB, lineA] に並び替え
        $this->postJson(route('equipments.rentals.lines.reorder'), [
            'festival_edition_id' => $this->edition->id,
            'group' => 'equipment',
            'line_ids' => [$lineB->id, $lineA->id],
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertSame(10, $lineB->fresh()->display_order);
        $this->assertSame(20, $lineA->fresh()->display_order);

        // CSV 出力順にも反映されること
        $csvRes = $this->get(route('equipments.rentals.export-csv', ['festival_edition_id' => $this->edition->id]));
        $csv = $csvRes->streamedContent();
        $posLed = strpos($csv, 'LED投光器');
        $posTent = strpos($csv, 'パイプテント【天幕カラー】');
        $this->assertNotFalse($posLed);
        $this->assertNotFalse($posTent);
        $this->assertLessThan($posTent, $posLed);
    }

    public function test_clone_from_edition_supports_price_modes_and_respects_omitted_include_expenses(): void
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
            'tax_rate' => 10.0,
            'notes' => '2025年メモ',
        ]);
        $pastOrder->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->tent->id,
            'name' => $this->tent->name,
            'unit' => '張',
            'quantity' => 8,
            'unit_price' => 6500, // 2025年単価（現行マスターは 8000）
            'display_order' => 10,
        ]);
        $pastOrder->lines()->create([
            'line_type' => RentalLineType::Expense->value,
            'equipment_id' => null,
            'name' => '運搬費',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => 10000,
            'display_order' => 20,
        ]);
        $pastOrder->lines()->create([
            'line_type' => RentalLineType::Overhead->value,
            'equipment_id' => null,
            'name' => '営業経費',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => 0,
            'rate' => 10.0,
            'display_order' => 30,
        ]);

        // 1. current_master モード + include_expenses=1 でコピー
        $this->post(route('equipments.rentals.clone-edition'), [
            'festival_edition_id' => $this->edition->id,
            'source_edition_id' => $pastEdition->id,
            'price_mode' => 'current_master',
            'include_expenses' => '1',
            'overwrite' => '0',
        ])->assertRedirect();

        $newOrder = RentalOrder::where('festival_edition_id', $this->edition->id)->firstOrFail();
        $clonedTent = $newOrder->lines()->where('equipment_id', $this->tent->id)->firstOrFail();
        $this->assertSame(8, $clonedTent->quantity);
        $this->assertSame(8000, $clonedTent->unit_price);
        $this->assertSame(1, $newOrder->lines()->where('line_type', RentalLineType::Expense->value)->count());
        $clonedOverhead = $newOrder->lines()->where('line_type', RentalLineType::Overhead->value)->firstOrFail();
        $this->assertSame(10.0, $clonedOverhead->rate);

        // current_master 単価ベースで再計算されること: (8*8000 + 10000)*10% = 7400
        $clonedRes = $this->get(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]));
        $clonedRes->assertSee('¥7,400');

        // 2. 既存明細ありで overwrite=0 はバリデーションエラー
        $this->post(route('equipments.rentals.clone-edition'), [
            'festival_edition_id' => $this->edition->id,
            'source_edition_id' => $pastEdition->id,
            'price_mode' => 'keep_source',
            'overwrite' => '0',
        ])->assertSessionHasErrors('overwrite');

        // 3. include_expenses キー未送信（チェック外し）でも諸経費がコピーされないこと
        $this->post(route('equipments.rentals.clone-edition'), [
            'festival_edition_id' => $this->edition->id,
            'source_edition_id' => $pastEdition->id,
            'price_mode' => 'keep_source',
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
            'tax_rate' => 10.0,
        ]);
        $order->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->tent->id,
            'name' => '=DANGEROUS_TENT',
            'unit' => '張',
            'quantity' => 4,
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
            'unit_price' => 5000,
            'display_order' => 20,
        ]);
        $order->lines()->create([
            'line_type' => RentalLineType::Overhead->value,
            'equipment_id' => null,
            'name' => '営業経費',
            'unit' => '式',
            'quantity' => 1,
            'unit_price' => 0,
            'rate' => 10.0,
            'display_order' => 30,
        ]);

        // CSV 出力（viewer も閲覧・出力可）
        // 資機材 32000 + 労務費等 5000 = 37000 -> 営業経費 10% = 3700
        // 税抜合計 40700, 税10% 4070, 税込 44770
        $csvRes = $this->get(route('equipments.rentals.export-csv', ['festival_edition_id' => $this->edition->id]));
        $csvRes->assertStatus(200);
        $csv = $csvRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=DANGEROUS_TENT", $csv);
        $this->assertStringContainsString("'+FORMULA_NOTE", $csv);
        $this->assertStringContainsString('定率経費', $csv);
        $this->assertStringContainsString('10%', $csv);
        $this->assertStringContainsString('資機材費 計 (税抜)', $csv);
        $this->assertStringContainsString('労務費等 計 (税抜)', $csv);
        $this->assertStringContainsString('営業経費 計 (税抜)', $csv);
        $this->assertStringContainsString('値引き・調整 計 (税抜)', $csv);
        $this->assertStringContainsString('32000', $csv);
        $this->assertStringContainsString('3700', $csv);
        $this->assertStringContainsString('40700', $csv);
        $this->assertStringContainsString('44770', $csv);

        // PDF 出力
        $pdfRes = $this->get(route('equipments.rentals.pdf', ['festival_edition_id' => $this->edition->id]));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        // PDF レンダリングビューにステータス表記が含まれず、営業経費・各小計が表示されること
        $pdfHtml = view('pdf.rental_order', app(DownloadRentalOrderPdfAction::class)->buildViewData($this->edition) + [
            'japaneseFontPath' => 'file:///tmp/dummy.ttf',
        ])->render();
        $this->assertStringNotContainsString('ステータス', $pdfHtml);
        $this->assertStringContainsString('労務費等・営業経費・値引き調整', $pdfHtml);
        $this->assertStringContainsString('営業経費 計 (税抜)', $pdfHtml);
        $this->assertStringContainsString('¥3,700', $pdfHtml);
        $this->assertStringContainsString('¥44,770', $pdfHtml);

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
            'tax_rate' => 10.0,
        ]);
        $line = $order->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->tent->id,
            'name' => $this->tent->name,
            'unit' => '張',
            'quantity' => 6,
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

        $order = RentalOrder::create([
            'festival_edition_id' => $this->edition->id,
            'vendor_name' => '株式会社オーバーカム',
            'tax_rate' => 10.0,
        ]);
        $line = $order->lines()->create([
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $this->tent->id,
            'name' => $this->tent->name,
            'unit' => '張',
            'quantity' => 1,
            'unit_price' => 8000,
            'display_order' => 10,
        ]);

        foreach ([$this->viewer, $staffUser] as $user) {
            $this->actingAs($user);

            $this->get(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]))
                ->assertStatus(200)
                ->assertSee('data-can-reorder="0"', false)
                ->assertDontSee('draggable="true"', false)
                ->assertDontSee('rental-drag-handle', false)
                ->assertDontSee('btn-move-line-up', false)
                ->assertDontSee('btn-move-line-down', false);

            $this->put(route('equipments.rentals.order.update'), [
                'festival_edition_id' => $this->edition->id,
                'vendor_name' => '不正更新',
                'tax_rate' => 10.0,
            ])->assertForbidden();

            $this->post(route('equipments.rentals.initialize'), [
                'festival_edition_id' => $this->edition->id,
            ])->assertForbidden();

            $this->post(route('equipments.rentals.sync-requirements'), [
                'festival_edition_id' => $this->edition->id,
            ])->assertForbidden();

            $this->postJson(route('equipments.rentals.lines.reorder'), [
                'festival_edition_id' => $this->edition->id,
                'group' => 'equipment',
                'line_ids' => [$line->id],
            ])->assertForbidden();
        }
    }
}
