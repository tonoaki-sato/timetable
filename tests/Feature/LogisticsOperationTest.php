<?php

namespace Tests\Feature;

use App\Actions\Logistics\DownloadLogisticsPdfAction;
use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsOperationStatus;
use App\Enums\LogisticsOperationType;
use App\Enums\LogisticsOperatorType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\Location;
use App\Models\LogisticsOperation;
use App\Models\LogisticsOperationItem;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class LogisticsOperationTest extends TestCase
{
    use RefreshDatabase;

    public function test_board_renders_with_operations_items_vite_scripts_modals_and_strict_csp(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create(['year' => 2026, 'name' => '第50回 テスト開催']);
        $fromLoc = Location::factory()->create(['name' => '番所地下倉庫']);
        $toLoc = Location::factory()->create(['name' => '番所前スペース']);
        $section = Section::factory()->create(['name' => 'ござ市']);
        $staff = Staff::factory()->create(['name' => '搬入出立会 太郎']);
        $equipment = Equipment::factory()->create(['name' => 'パイプ椅子', 'unit' => '脚']);

        $operation = LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'day_phase' => LogisticsDayPhase::PreDay->value,
            'operation_type' => LogisticsOperationType::StorageOut->value,
            'title' => 'ござ市用備品 倉庫出し第1便',
            'target_date' => '2026-10-16',
            'start_time' => '13:00',
            'end_time' => '15:00',
            'from_location_id' => $fromLoc->id,
            'to_location_id' => $toLoc->id,
            'operator_type' => LogisticsOperatorType::Committee->value,
            'section_id' => $section->id,
            'witness_required' => true,
            'witness_staff_id' => $staff->id,
            'status' => LogisticsOperationStatus::InProgress->value,
        ]);

        LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $operation->id,
            'equipment_id' => $equipment->id,
            'item_name' => $equipment->name,
            'quantity' => 30,
            'unit' => '脚',
            'is_checked' => true,
        ]);
        LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $operation->id,
            'equipment_id' => null,
            'item_name' => '予備養生テープ・縄一式',
            'quantity' => 2,
            'unit' => '箱',
            'is_checked' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('logistics.index', ['festival_edition_id' => $edition->id]));

        $response->assertStatus(200);
        $response->assertSee('ござ市用備品 倉庫出し第1便');
        $response->assertSee('パイプ椅子');
        $response->assertSee('予備養生テープ・縄一式');
        $response->assertSee('番所地下倉庫');
        $response->assertSee('番所前スペース');
        $response->assertSee('id="logistics-operation-form-modal"', false);
        $response->assertSee('id="logistics-detail-modal"', false);
        $response->assertSee('id="logistics-clone-modal"', false);

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/logistics(\.js|-[a-zA-Z0-9_-]+\.js)/', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
    }

    public function test_admin_can_create_update_and_delete_operation_with_master_and_freetext_items(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $fromLoc = Location::factory()->create(['name' => '番所地下倉庫']);
        $toLoc = Location::factory()->create(['name' => 'コミュニティルーム']);
        $section = Section::factory()->create(['name' => '本陣']);
        $staff = Staff::factory()->create(['name' => '確認担当者']);
        $equipment = Equipment::factory()->create(['name' => '折りたたみ長机', 'unit' => '台']);

        // Create with 1 master item + 1 free-text item
        $storeResponse = $this->actingAs($admin)->post(route('logistics.operations.store'), [
            'festival_edition_id' => $edition->id,
            'day_phase' => LogisticsDayPhase::Day1Morning->value,
            'operation_type' => LogisticsOperationType::Move->value,
            'title' => '本陣受付設営 搬入便',
            'target_date' => '2026-10-17',
            'start_time' => '07:30',
            'end_time' => '08:30',
            'from_location_id' => $fromLoc->id,
            'to_location_id' => $toLoc->id,
            'operator_type' => LogisticsOperatorType::Committee->value,
            'section_id' => $section->id,
            'witness_required' => '1',
            'witness_staff_id' => $staff->id,
            'status' => LogisticsOperationStatus::Planned->value,
            'notes' => '受付開始15分前までに搬入完了のこと',
            'items' => [
                [
                    'equipment_id' => $equipment->id,
                    'item_name' => $equipment->name,
                    'quantity' => 6,
                    'unit' => '台',
                    'quantity_note' => '白布付き',
                ],
                [
                    'equipment_id' => '',
                    'item_name' => '受付文具ケース',
                    'quantity' => 1,
                    'unit' => '式',
                    'quantity_note' => '',
                ],
            ],
        ]);

        $storeResponse->assertRedirect(route('logistics.index', ['festival_edition_id' => $edition->id]));

        $operation = LogisticsOperation::where('title', '本陣受付設営 搬入便')->firstOrFail();
        $this->assertSame(2, $operation->items()->count());
        $this->assertDatabaseHas('logistics_operation_items', [
            'logistics_operation_id' => $operation->id,
            'equipment_id' => $equipment->id,
            'item_name' => '折りたたみ長机',
            'quantity' => 6,
            'quantity_note' => '白布付き',
        ]);
        $this->assertDatabaseHas('logistics_operation_items', [
            'logistics_operation_id' => $operation->id,
            'equipment_id' => null,
            'item_name' => '受付文具ケース',
            'quantity' => 1,
        ]);

        // Update replacing items (including 0-item operation check on second update)
        $updateResponse = $this->actingAs($admin)->put(route('logistics.operations.update', $operation), [
            'day_phase' => LogisticsDayPhase::Day1Evening->value,
            'operation_type' => LogisticsOperationType::NightStorage->value,
            'title' => '本陣受付 夜間保管便',
            'target_date' => '2026-10-17',
            'start_time' => '17:30',
            'end_time' => '18:30',
            'from_location_id' => $toLoc->id,
            'to_location_id' => $fromLoc->id,
            'operator_type' => LogisticsOperatorType::Committee->value,
            'section_id' => $section->id,
            'witness_required' => '0',
            'status' => LogisticsOperationStatus::InProgress->value,
            'items' => [
                [
                    'equipment_id' => $equipment->id,
                    'item_name' => $equipment->name,
                    'quantity' => 4,
                    'unit' => '台',
                ],
            ],
        ]);

        $updateResponse->assertRedirect(route('logistics.index', ['festival_edition_id' => $edition->id]));
        $operation->refresh();
        $this->assertSame('本陣受付 夜間保管便', $operation->title);
        $this->assertFalse((bool) $operation->witness_required);
        $this->assertSame(1, $operation->items()->count());

        // 0-item operation is valid
        $zeroItemResponse = $this->actingAs($admin)->post(route('logistics.operations.store'), [
            'festival_edition_id' => $edition->id,
            'day_phase' => LogisticsDayPhase::PreDay->value,
            'operation_type' => LogisticsOperationType::Other->value,
            'title' => 'トラック空車回送',
            'operator_type' => LogisticsOperatorType::EventCompany->value,
            'status' => LogisticsOperationStatus::Planned->value,
        ]);
        $zeroItemResponse->assertRedirect();
        $zeroOp = LogisticsOperation::where('title', 'トラック空車回送')->firstOrFail();
        $this->assertSame(0, $zeroOp->items()->count());

        // Delete
        $deleteResponse = $this->actingAs($admin)->delete(route('logistics.operations.destroy', $operation));
        $deleteResponse->assertRedirect(route('logistics.index', ['festival_edition_id' => $edition->id]));
        $this->assertDatabaseMissing('logistics_operations', ['id' => $operation->id]);
        $this->assertDatabaseMissing('logistics_operation_items', ['logistics_operation_id' => $operation->id]);
    }

    public function test_validation_and_rbac_for_operations(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create();

        // Validation error: missing title, invalid enum, end_time before start_time
        $invalidResponse = $this->actingAs($admin)->post(route('logistics.operations.store'), [
            'festival_edition_id' => $edition->id,
            'day_phase' => 'invalid_phase',
            'operation_type' => 'invalid_type',
            'operator_type' => 'invalid_operator',
            'status' => LogisticsOperationStatus::Planned->value,
            'title' => '',
            'start_time' => '15:00',
            'end_time' => '14:00',
        ]);
        $invalidResponse->assertSessionHasErrors([
            'day_phase',
            'operation_type',
            'operator_type',
            'title',
            'end_time',
        ]);

        // Viewer can view board/timeline/lookup/print, but cannot mutate
        $this->actingAs($viewer)->get(route('logistics.index', ['festival_edition_id' => $edition->id]))->assertOk();
        $this->actingAs($viewer)->post(route('logistics.operations.store'), [
            'festival_edition_id' => $edition->id,
            'day_phase' => LogisticsDayPhase::PreDay->value,
            'operation_type' => LogisticsOperationType::StorageOut->value,
            'operator_type' => LogisticsOperatorType::Committee->value,
            'status' => LogisticsOperationStatus::Planned->value,
            'title' => '閲覧者による登録試行',
        ])->assertForbidden();

        $operation = LogisticsOperation::factory()->create(['festival_edition_id' => $edition->id]);
        $this->actingAs($viewer)->patchJson(route('logistics.operations.update-status', $operation), [
            'status' => LogisticsOperationStatus::Completed->value,
        ])->assertForbidden();
        $this->actingAs($viewer)->delete(route('logistics.operations.destroy', $operation))->assertForbidden();
    }

    public function test_quick_status_update_item_check_toggle_and_check_all_json_endpoints(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create();
        $operation = LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'status' => LogisticsOperationStatus::Planned->value,
        ]);
        $itemA = LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $operation->id,
            'item_name' => 'テント 2間×3間',
            'is_checked' => false,
        ]);
        $itemB = LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $operation->id,
            'item_name' => 'ウエイト 20kg',
            'is_checked' => false,
        ]);

        // 1-tap status cycle
        $statusRes = $this->actingAs($operator)->patchJson(route('logistics.operations.update-status', $operation), [
            'status' => LogisticsOperationStatus::InProgress->value,
        ]);
        $statusRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', LogisticsOperationStatus::InProgress->value);
        $this->assertDatabaseHas('logistics_operations', [
            'id' => $operation->id,
            'status' => LogisticsOperationStatus::InProgress->value,
        ]);

        // 1-tap single item toggle
        $toggleRes = $this->actingAs($operator)->patchJson(
            route('logistics.operations.items.toggle', [$operation, $itemA]),
            ['is_checked' => true]
        );
        $toggleRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_checked', true)
            ->assertJsonPath('checked_items_count', 1)
            ->assertJsonPath('total_items_count', 2);
        $this->assertTrue((bool) $itemA->fresh()->is_checked);

        // Check-all
        $checkAllRes = $this->actingAs($operator)->postJson(
            route('logistics.operations.check-all', $operation),
            ['checked' => true]
        );
        $checkAllRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('checked_items_count', 2)
            ->assertJsonPath('total_items_count', 2);
        $this->assertTrue((bool) $itemB->fresh()->is_checked);
    }

    public function test_clone_from_edition_shifts_dates_and_resets_progress(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $sourceEdition = FestivalEdition::factory()->create(['year' => 2025, 'name' => '第49回']);
        $targetEdition = FestivalEdition::factory()->create(['year' => 2026, 'name' => '第50回']);

        Timetable::factory()->create(['festival_edition_id' => $sourceEdition->id, 'target_date' => '2025-10-18']);
        Timetable::factory()->create(['festival_edition_id' => $targetEdition->id, 'target_date' => '2026-10-17']);

        $sourceOp = LogisticsOperation::factory()->create([
            'festival_edition_id' => $sourceEdition->id,
            'day_phase' => LogisticsDayPhase::Day1Morning->value,
            'title' => '前年からの複製便',
            'target_date' => '2025-10-18',
            'status' => LogisticsOperationStatus::Completed->value,
        ]);
        LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $sourceOp->id,
            'item_name' => '長机',
            'quantity' => 10,
            'is_checked' => true,
            'checked_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post(route('logistics.clone-edition'), [
            'source_edition_id' => $sourceEdition->id,
            'target_edition_id' => $targetEdition->id,
            'override_existing' => '1',
        ]);

        $response->assertRedirect(route('logistics.index', ['festival_edition_id' => $targetEdition->id]));

        $clonedOp = LogisticsOperation::where('festival_edition_id', $targetEdition->id)->firstOrFail();
        $this->assertSame('前年からの複製便', $clonedOp->title);
        $this->assertSame('2026-10-17', $clonedOp->target_date?->format('Y-m-d'));
        $this->assertSame(LogisticsOperationStatus::Planned->value, $clonedOp->status);

        $clonedItem = $clonedOp->items()->firstOrFail();
        $this->assertSame('長机', $clonedItem->item_name);
        $this->assertSame(10, $clonedItem->quantity);
        $this->assertFalse((bool) $clonedItem->is_checked);
        $this->assertNull($clonedItem->checked_at);
    }

    public function test_generate_standard_creates_thirteen_operations_idempotently(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        Timetable::factory()->create(['festival_edition_id' => $edition->id, 'target_date' => '2026-10-17']);
        Timetable::factory()->create(['festival_edition_id' => $edition->id, 'target_date' => '2026-10-18']);

        $first = $this->actingAs($admin)->post(route('logistics.generate-standard'), [
            'festival_edition_id' => $edition->id,
            'overwrite' => '0',
        ]);
        $first->assertRedirect(route('logistics.index', ['festival_edition_id' => $edition->id]));
        $this->assertSame(13, LogisticsOperation::where('festival_edition_id', $edition->id)->count());

        // Re-running with overwrite=0 must stay idempotent at 13
        $second = $this->actingAs($admin)->post(route('logistics.generate-standard'), [
            'festival_edition_id' => $edition->id,
            'overwrite' => '0',
        ]);
        $second->assertRedirect();
        $this->assertSame(13, LogisticsOperation::where('festival_edition_id', $edition->id)->count());
    }

    public function test_pdf_export_returns_valid_pdf_with_filters_and_positive_margins(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create(['year' => 2026, 'name' => 'PDFテスト回次']);

        $op = LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'day_phase' => LogisticsDayPhase::PreDay->value,
            'operator_type' => LogisticsOperatorType::Committee->value,
            'title' => 'PDF対象の前日便',
            'witness_required' => true,
        ]);
        LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $op->id,
            'item_name' => '消火器 10型',
            'quantity' => 5,
            'unit' => '本',
        ]);

        $response = $this->actingAs($admin)->get(route('logistics.print', [
            'festival_edition_id' => $edition->id,
            'phase' => LogisticsDayPhase::PreDay->value,
            'operator_type' => LogisticsOperatorType::Committee->value,
            'witness_only' => '1',
        ]));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        /** @var DownloadLogisticsPdfAction $action */
        $action = app(DownloadLogisticsPdfAction::class);
        $dompdf = $action->renderDompdf(Request::create('/logistics/print', 'GET', [
            'phase' => LogisticsDayPhase::PreDay->value,
        ]), $edition);

        $basePageStyle = $dompdf->getCss()->get_page_styles()['base'] ?? null;
        $this->assertNotNull($basePageStyle);
        $this->assertGreaterThan(0, $basePageStyle->margin_top);
    }
}
