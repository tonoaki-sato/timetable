<?php

namespace Tests\Feature;

use App\Actions\Goza\DownloadGozaRentalOrderPdfAction;
use App\Actions\Goza\SyncGozaLogisticsPlanAction;
use App\Enums\EquipmentCategory;
use App\Enums\EquipmentDayPhase;
use App\Enums\Goza\GozaApplicationStatus;
use App\Models\Equipment;
use App\Models\EquipmentLogisticsPlan;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaExtinguisherAllocation;
use App\Models\GozaRentalItem;
use App\Models\Location;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GozaEquipmentSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $viewer;

    protected FestivalEdition $edition;

    protected Timetable $day1;

    protected Timetable $day2;

    protected Location $warehouse;

    protected Equipment $tarpEquip;

    protected Equipment $tableEquip;

    protected Equipment $extinguisherEquip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->edition = FestivalEdition::factory()->create(['year' => 2026, 'name' => '第2026回ござ市']);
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

        $this->warehouse = Location::factory()->create(['name' => '番所地下倉庫']);
        Location::factory()->create(['name' => '保土ケ谷税務署駐車場（一次集積）']);

        $this->tarpEquip = Equipment::factory()->committee()->create([
            'code' => 'EQ-TARP',
            'name' => 'タープテント',
            'category' => EquipmentCategory::GozaTarpTent->value,
            'quantity' => 5,
            'unit' => '張',
            'storage_location_id' => $this->warehouse->id,
            'is_purchasable_on_shortage' => true,
        ]);
        $tarpRental = GozaRentalItem::factory()->create([
            'equipment_id' => $this->tarpEquip->id,
            'name' => 'タープテント',
            'unit_price' => 3000,
            'unit_pack_size' => 1,
            'unit_label' => '張',
        ]);

        $this->tableEquip = Equipment::factory()->rental()->create([
            'code' => 'EQ-TBL',
            'name' => '=ベニヤ長机',
            'specification' => '=1800x450',
            'category' => EquipmentCategory::GozaTable->value,
            'unit' => '台',
        ]);
        $tableRental = GozaRentalItem::factory()->create([
            'equipment_id' => $this->tableEquip->id,
            'name' => '長机',
            'unit_price' => 1000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
        ]);

        $this->extinguisherEquip = Equipment::factory()->committee()->create([
            'code' => 'EQ-EXT',
            'name' => '消火器',
            'category' => EquipmentCategory::Safety->value,
            'quantity' => 20,
            'unit' => '本',
            'storage_location_id' => $this->warehouse->id,
        ]);

        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $app->equipments()->create([
            'goza_rental_item_id' => $tarpRental->id,
            'requested_qty' => 8,
            'unit_price' => 3000,
            'unit_pack_size' => 1,
            'unit_label' => '張',
            'subtotal_fee' => 24000,
        ]);
        $app->equipments()->create([
            'goza_rental_item_id' => $tableRental->id,
            'requested_qty' => 14,
            'unit_price' => 1000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
            'subtotal_fee' => 14000,
        ]);

        GozaExtinguisherAllocation::factory()->count(3)->create([
            'timetable_id' => $this->day1->id,
        ]);
    }

    public function test_summary_screen_renders_with_vite_script_purchase_alert_and_no_rose_classes(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('goza.equipments.summary', ['festival_edition_id' => $this->edition->id]));

        $response->assertStatus(200);
        $response->assertSee('貸出備品確定集計・発注・搬出連携');
        $response->assertSee('不足 3張（要購入検討）');
        $response->assertSee('=ベニヤ長机');
        $response->assertSee('14 台');

        $content = $response->getContent();
        $this->assertStringNotContainsString('rose-', $content);
        $this->assertTrue(
            str_contains($content, 'goza-equipments.js') || str_contains($content, 'goza-equipments-'),
            'goza-equipments.js Vite asset must be rendered.'
        );
    }

    public function test_rental_order_csv_contains_utf8_bom_and_sanitizes_formula_injection(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('goza.equipments.rental-order.csv', ['festival_edition_id' => $this->edition->id]));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=ベニヤ長机", $csv);
        $this->assertStringContainsString("'=1800x450", $csv);
        $this->assertStringContainsString(',14,', $csv);
    }

    public function test_rental_order_pdf_generates_valid_pdf_and_preserves_page_margins(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('goza.equipments.rental-order.pdf', ['festival_edition_id' => $this->edition->id]));

        $response->assertStatus(200);
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());

        /** @var DownloadGozaRentalOrderPdfAction $action */
        $action = app(DownloadGozaRentalOrderPdfAction::class);
        $dompdf = $action->renderDompdf($this->edition);
        $pageStyles = $dompdf->getCss()->get_page_styles();
        $this->assertGreaterThan(0, (float) $pageStyles['base']->margin_top);
    }

    public function test_sync_logistics_creates_five_phases_preserves_manual_plans_and_is_idempotent(): void
    {
        // viewer は 403
        $this->actingAs($this->viewer)
            ->post(route('goza.equipments.sync-logistics'), [
                'festival_edition_id' => $this->edition->id,
                'timetable_id' => $this->day1->id,
            ])
            ->assertStatus(403);

        // 手動登録計画をあらかじめ作成（上書きされないことを確認）
        $manualPlan = EquipmentLogisticsPlan::create([
            'timetable_id' => $this->day1->id,
            'equipment_id' => $this->tarpEquip->id,
            'day_phase' => EquipmentDayPhase::Other->value,
            'action_type' => 'other',
            'title' => '手動点検タスク',
            'quantity' => 1,
            'notes' => '本部手動登録メモ',
        ]);

        // 初回同期: タープテント8張 + 消火器3本 = 2品目 × 5ステップ = 10件作成
        $this->actingAs($this->admin)
            ->post(route('goza.equipments.sync-logistics'), [
                'festival_edition_id' => $this->edition->id,
                'timetable_id' => $this->day1->id,
            ])
            ->assertRedirect(route('goza.equipments.summary', ['festival_edition_id' => $this->edition->id]));

        $this->assertDatabaseHas('equipment_logistics_plans', [
            'id' => $manualPlan->id,
            'title' => '手動点検タスク',
        ]);
        $this->assertSame(
            10,
            EquipmentLogisticsPlan::where('timetable_id', $this->day1->id)
                ->where('notes', 'like', SyncGozaLogisticsPlanAction::AUTO_NOTE_PREFIX.'%')
                ->count()
        );
        $this->assertDatabaseHas('equipment_logistics_plans', [
            'timetable_id' => $this->day1->id,
            'equipment_id' => $this->tarpEquip->id,
            'day_phase' => EquipmentDayPhase::Day1Evening->value,
            'quantity' => 8,
        ]);
        $this->assertDatabaseHas('equipment_logistics_plans', [
            'timetable_id' => $this->day1->id,
            'equipment_id' => $this->extinguisherEquip->id,
            'day_phase' => EquipmentDayPhase::Day2Morning->value,
            'quantity' => 3,
        ]);

        // 再実行しても自動連携行は重複せず10件のまま冪等
        $this->actingAs($this->admin)
            ->post(route('goza.equipments.sync-logistics'), [
                'festival_edition_id' => $this->edition->id,
                'timetable_id' => $this->day1->id,
            ])
            ->assertRedirect();

        $this->assertSame(
            10,
            EquipmentLogisticsPlan::where('timetable_id', $this->day1->id)
                ->where('notes', 'like', SyncGozaLogisticsPlanAction::AUTO_NOTE_PREFIX.'%')
                ->count()
        );
    }
}
