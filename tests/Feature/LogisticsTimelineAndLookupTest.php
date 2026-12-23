<?php

namespace Tests\Feature;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsOperationStatus;
use App\Enums\LogisticsOperatorType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\Location;
use App\Models\LogisticsOperation;
use App\Models\LogisticsOperationItem;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogisticsTimelineAndLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_timeline_renders_timed_unspecified_time_and_unspecified_date_operations_with_strict_csp(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $section = Section::factory()->create(['name' => 'カラーコーン']);
        $locFrom = Location::factory()->create(['name' => '番所地下倉庫']);
        $locTo = Location::factory()->create(['name' => '税務署前駐車場']);

        // 1. Timed operation
        $timedOp = LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'day_phase' => LogisticsDayPhase::Day1Morning->value,
            'title' => 'コーン朝設営便',
            'target_date' => '2026-10-17',
            'start_time' => '07:00',
            'end_time' => '08:30',
            'from_location_id' => $locFrom->id,
            'to_location_id' => $locTo->id,
            'operator_type' => LogisticsOperatorType::Committee->value,
            'section_id' => $section->id,
            'status' => LogisticsOperationStatus::InProgress->value,
        ]);
        LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $timedOp->id,
            'item_name' => 'カラーコーン',
            'quantity' => 50,
            'unit' => '本',
        ]);

        // 2. Date set, time unspecified
        LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'day_phase' => LogisticsDayPhase::PreDay->value,
            'title' => '時間帯未定の前日搬入',
            'target_date' => '2026-10-16',
            'start_time' => null,
            'end_time' => null,
            'operator_type' => LogisticsOperatorType::EventCompany->value,
        ]);

        // 3. Date unspecified
        LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'day_phase' => LogisticsDayPhase::Other->value,
            'title' => '日程未定の事前手配',
            'target_date' => null,
            'start_time' => null,
            'end_time' => null,
            'operator_type' => LogisticsOperatorType::Committee->value,
        ]);

        $response = $this->actingAs($admin)->get(route('logistics.timeline', [
            'festival_edition_id' => $edition->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('コーン朝設営便');
        $response->assertSee('時間帯未定の前日搬入');
        $response->assertSee('日程未定の事前手配');
        $response->assertSee('カラーコーン');

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/logistics-timeline(\.js|-[a-zA-Z0-9_-]+\.js)/', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
    }

    public function test_lookup_renders_location_and_equipment_movements_with_strict_csp(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $locFrom = Location::factory()->create(['name' => '番所地下倉庫']);
        $locTo = Location::factory()->create(['name' => '番所前スペース']);
        $equipment = Equipment::factory()->create(['name' => '折りたたみ長机', 'unit' => '台']);

        $operation = LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'day_phase' => LogisticsDayPhase::PreDay->value,
            'title' => '長机倉庫出し便',
            'target_date' => '2026-10-16',
            'from_location_id' => $locFrom->id,
            'to_location_id' => $locTo->id,
        ]);
        LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $operation->id,
            'equipment_id' => $equipment->id,
            'item_name' => $equipment->name,
            'quantity' => 20,
            'unit' => '台',
        ]);
        LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $operation->id,
            'equipment_id' => null,
            'item_name' => '現地掲示ポスター',
            'quantity' => 4,
            'unit' => '枚',
        ]);

        $response = $this->actingAs($admin)->get(route('logistics.lookup', [
            'festival_edition_id' => $edition->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('番所地下倉庫');
        $response->assertSee('番所前スペース');
        $response->assertSee('折りたたみ長机');
        $response->assertSee('現地掲示ポスター');
        $response->assertSee('長机倉庫出し便');

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/logistics-lookup(\.js|-[a-zA-Z0-9_-]+\.js)/', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
    }
}
