<?php

namespace Tests\Unit;

use App\Enums\EquipmentCategory;
use App\Enums\Goza\GozaApplicationStatus;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaExtinguisherAllocation;
use App\Models\GozaRentalItem;
use App\Models\Location;
use App\Models\Timetable;
use App\Services\GozaEquipmentAggregationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GozaEquipmentAggregationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected GozaEquipmentAggregationService $service;

    protected FestivalEdition $edition;

    protected Location $warehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(GozaEquipmentAggregationService::class);
        $this->edition = FestivalEdition::factory()->create(['year' => 2026]);
        $this->warehouse = Location::factory()->create(['name' => '番所地下倉庫']);
    }

    public function test_aggregates_approved_only_and_computes_pack_size_shortage_and_pipe_tent_exclusion(): void
    {
        // 1. 実行委員会用意: ウエイト (1:N の2プラン + 保有在庫30個に対し36個必要 → 6個不足)
        $weightEquip = Equipment::factory()->committee()->create([
            'name' => 'ウエイト',
            'category' => EquipmentCategory::GozaWeight->value,
            'quantity' => 30,
            'unit' => '個',
            'is_purchasable_on_shortage' => true,
            'storage_location_id' => $this->warehouse->id,
        ]);
        $weightSinglePlan = GozaRentalItem::factory()->create([
            'equipment_id' => $weightEquip->id,
            'name' => 'ウエイト（1個単位）',
            'unit_price' => 300,
            'unit_pack_size' => 1,
            'unit_label' => '個',
        ]);
        $weightSetPlan = GozaRentalItem::factory()->create([
            'equipment_id' => $weightEquip->id,
            'name' => 'ウエイト（4個セット）',
            'unit_price' => 1200,
            'unit_pack_size' => 4,
            'unit_label' => '組',
        ]);

        // 2. レンタル会社発注: 机
        $tableEquip = Equipment::factory()->rental()->create([
            'name' => '長机',
            'category' => EquipmentCategory::GozaTable->value,
            'unit' => '台',
        ]);
        $tableRental = GozaRentalItem::factory()->create([
            'equipment_id' => $tableEquip->id,
            'name' => '長机',
            'unit_price' => 1000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
        ]);

        // 3. パイプテント用三方幕（万一DBに残存していても厳密除外されること）
        $pipeScreenEquip = Equipment::factory()->rental()->create([
            'name' => 'パイプテント用三方幕',
            'category' => EquipmentCategory::PipeScreen->value,
        ]);
        $pipeScreenRental = GozaRentalItem::factory()->create([
            'equipment_id' => $pipeScreenEquip->id,
            'name' => 'パイプ幕',
            'unit_price' => 5000,
            'unit_pack_size' => 1,
            'unit_label' => '枚',
        ]);

        // 確定申込1: 単体ウエイト 12個 + 4個セット 6組(=24個) => 計36個, 机 3台
        $approvedApp = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $approvedApp->equipments()->create([
            'goza_rental_item_id' => $weightSinglePlan->id,
            'requested_qty' => 12,
            'unit_price' => 300,
            'unit_pack_size' => 1,
            'unit_label' => '個',
            'subtotal_fee' => 3600,
        ]);
        $approvedApp->equipments()->create([
            'goza_rental_item_id' => $weightSetPlan->id,
            'requested_qty' => 6,
            'unit_price' => 1200,
            'unit_pack_size' => 4,
            'unit_label' => '組',
            'subtotal_fee' => 7200,
        ]);
        $approvedApp->equipments()->create([
            'goza_rental_item_id' => $tableRental->id,
            'requested_qty' => 3,
            'unit_price' => 1000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
            'subtotal_fee' => 3000,
        ]);
        $approvedApp->equipments()->create([
            'goza_rental_item_id' => $pipeScreenRental->id,
            'requested_qty' => 2,
            'unit_price' => 5000,
            'unit_pack_size' => 1,
            'unit_label' => '枚',
            'subtotal_fee' => 10000,
        ]);

        // 未確定・キャンセル申込（集計に含めないこと）
        $cancelledApp = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'status' => GozaApplicationStatus::Cancelled->value,
        ]);
        $cancelledApp->equipments()->create([
            'goza_rental_item_id' => $tableRental->id,
            'requested_qty' => 99,
            'unit_price' => 1000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
            'subtotal_fee' => 99000,
        ]);

        $timetable = Timetable::factory()->create(['festival_edition_id' => $this->edition->id]);
        GozaExtinguisherAllocation::factory()->count(4)->create([
            'timetable_id' => $timetable->id,
        ]);

        $result = $this->service->aggregateForEdition($this->edition);

        $this->assertSame(1, $result['summary']['approved_application_count']);
        $this->assertSame(36, $result['summary']['committee_total_physical_qty']);
        $this->assertSame(1, $result['summary']['committee_shortage_item_count']);
        $this->assertSame(6, $result['summary']['committee_shortage_total_qty']);
        $this->assertSame(3, $result['summary']['rental_total_physical_qty']);
        $this->assertSame(4, $result['summary']['max_extinguisher_count']);

        $weightRow = $result['committee_items'][0];
        $this->assertSame(30, $weightRow['stock_qty']);
        $this->assertSame(36, $weightRow['total_physical_qty']);
        $this->assertSame(6, $weightRow['shortage_qty']);
        $this->assertTrue($weightRow['needs_purchase_alert']);
        $this->assertCount(2, $weightRow['breakdowns']);

        $this->assertCount(1, $result['rental_items']);
        $this->assertSame('長机', $result['rental_items'][0]['name']);
        $this->assertSame(3, $result['rental_items'][0]['total_physical_qty']);
    }
}
