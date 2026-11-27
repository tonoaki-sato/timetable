<?php

namespace Tests\Unit;

use App\Enums\Goza\GozaExtinguisherAllocationType;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\LayoutItemType;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Timetable;
use App\Models\Vendor;
use App\Services\GozaExtinguisherCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GozaExtinguisherCalculatorServiceTest extends TestCase
{
    use RefreshDatabase;

    protected GozaExtinguisherCalculatorService $calculator;

    protected Timetable $timetable;

    protected LayoutMap $map;

    protected LayoutArea $areaA;

    protected LayoutArea $areaB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = app(GozaExtinguisherCalculatorService::class);

        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $this->timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '本祭1日目',
        ]);
        $this->map = LayoutMap::create([
            'timetable_id' => $this->timetable->id,
            'name' => '会場配置図',
        ]);
        $this->areaA = LayoutArea::create([
            'name' => 'A列エリア',
            'display_order' => 10,
            'is_active' => true,
        ]);
        $this->areaB = LayoutArea::create([
            'name' => 'B列エリア',
            'display_order' => 20,
            'is_active' => true,
        ]);
    }

    protected function makeBooth(string $code, array $attributes = []): LayoutItem
    {
        return LayoutItem::create(array_merge([
            'layout_map_id' => $this->map->id,
            'layout_area_id' => $this->areaA->id,
            'item_type' => LayoutItemType::Booth,
            'code' => $code,
            'name' => 'ブース '.$code,
            'status' => 'confirmed',
            'category' => 'goza_outdoor_cooking',
            'booth_type' => 'tent',
            'fire_usage_type' => GozaFireUsageType::Fire->value,
            'is_own_storefront' => false,
        ], $attributes));
    }

    public function test_rule1_and_rule2_exclude_none_electricity_only_and_own_storefront(): void
    {
        // 対象外3件: 火気なし・電気調理のみ(かき氷等)・自店前
        $this->makeBooth('A01', [
            'fire_usage_type' => GozaFireUsageType::None->value,
        ]);
        $this->makeBooth('A02', [
            'fire_usage_type' => GozaFireUsageType::ElectricityOnly->value,
            'name' => 'かき氷屋',
        ]);
        $this->makeBooth('A03', [
            'fire_usage_type' => GozaFireUsageType::Fire->value,
            'is_own_storefront' => true,
            'name' => '自店前焼鳥',
        ]);

        // 申込から自店前フラグを継承する対象外ケースも確認
        $appOwn = GozaApplication::factory()->create([
            'fire_usage_type' => GozaFireUsageType::Fire->value,
            'is_own_storefront' => true,
        ]);
        $this->makeBooth('A04', [
            'goza_application_id' => $appOwn->id,
            'fire_usage_type' => GozaFireUsageType::Fire->value,
            'is_own_storefront' => false,
        ]);

        // 有効対象1件のみ (A05)
        $target = $this->makeBooth('A05');

        $result = $this->calculator->recalculateForTimetable($this->timetable);

        $this->assertCount(1, $result['allocations']);
        $this->assertCount(4, $result['excluded']);
        $this->assertSame('EX-01', $result['allocations']->first()->extinguisher_code);
        $this->assertSame(GozaExtinguisherAllocationType::Single->value, $result['allocations']->first()->allocation_type);
        $this->assertSame([$target->id], $result['allocations']->first()->layoutItems->pluck('id')->all());
    }

    public function test_rule3_and_rule4_pair_consecutive_booths_and_leave_remainder_single(): void
    {
        // A01, A02, A03 (3連続 → [A01, A02] 共用1 + [A03] 単独1)
        // A04 は対象外（電気のみ）なので分断線
        // A05, A06, A07, A08 (4連続 → [A05, A06] 共用1 + [A07, A08] 共用1)
        $a01 = $this->makeBooth('A01');
        $a02 = $this->makeBooth('A02');
        $a03 = $this->makeBooth('A03');
        $this->makeBooth('A04', ['fire_usage_type' => GozaFireUsageType::ElectricityOnly->value]);
        $a05 = $this->makeBooth('A05');
        $a06 = $this->makeBooth('A06');
        $a07 = $this->makeBooth('A07');
        $a08 = $this->makeBooth('A08');

        $result = $this->calculator->recalculateForTimetable($this->timetable);
        $allocations = $result['allocations']->values();

        $this->assertCount(4, $allocations);

        $this->assertSame('EX-01', $allocations[0]->extinguisher_code);
        $this->assertSame(GozaExtinguisherAllocationType::SharedPair->value, $allocations[0]->allocation_type);
        $this->assertSame([$a01->id, $a02->id], $allocations[0]->layoutItems->pluck('id')->all());

        $this->assertSame('EX-02', $allocations[1]->extinguisher_code);
        $this->assertSame(GozaExtinguisherAllocationType::Single->value, $allocations[1]->allocation_type);
        $this->assertSame([$a03->id], $allocations[1]->layoutItems->pluck('id')->all());

        $this->assertSame('EX-03', $allocations[2]->extinguisher_code);
        $this->assertSame(GozaExtinguisherAllocationType::SharedPair->value, $allocations[2]->allocation_type);
        $this->assertSame([$a05->id, $a06->id], $allocations[2]->layoutItems->pluck('id')->all());

        $this->assertSame('EX-04', $allocations[3]->extinguisher_code);
        $this->assertSame(GozaExtinguisherAllocationType::SharedPair->value, $allocations[3]->allocation_type);
        $this->assertSame([$a07->id, $a08->id], $allocations[3]->layoutItems->pluck('id')->all());
    }

    public function test_different_areas_do_not_pair_even_if_numbers_look_sequential(): void
    {
        $a10 = $this->makeBooth('A10', ['layout_area_id' => $this->areaA->id]);
        $a11 = $this->makeBooth('A11', ['layout_area_id' => $this->areaB->id]);

        $result = $this->calculator->recalculateForTimetable($this->timetable);
        $allocations = $result['allocations']->values();

        $this->assertCount(2, $allocations);
        $this->assertSame(GozaExtinguisherAllocationType::Single->value, $allocations[0]->allocation_type);
        $this->assertSame([$a10->id], $allocations[0]->layoutItems->pluck('id')->all());
        $this->assertSame(GozaExtinguisherAllocationType::Single->value, $allocations[1]->allocation_type);
        $this->assertSame([$a11->id], $allocations[1]->layoutItems->pluck('id')->all());
    }

    public function test_manual_pair_and_split_renumbers_cleanly(): void
    {
        $vendor1 = Vendor::factory()->create(['name' => 'やきそば屋']);
        $vendor2 = Vendor::factory()->create(['name' => 'たこやき屋']);
        $b01 = $this->makeBooth('B01', ['vendor_id' => $vendor1->id]);
        $b05 = $this->makeBooth('B05', ['vendor_id' => $vendor2->id]);

        $this->calculator->recalculateForTimetable($this->timetable);
        $this->assertDatabaseCount('goza_extinguisher_allocations', 2);

        $paired = $this->calculator->pairItems($this->timetable, $b01->id, $b05->id, '角地共用');
        $this->assertSame(GozaExtinguisherAllocationType::SharedPair->value, $paired->allocation_type);
        $this->assertSame('EX-01', $paired->extinguisher_code);
        $this->assertSame('角地共用', $paired->notes);
        $this->assertDatabaseCount('goza_extinguisher_allocations', 1);

        $this->calculator->splitAllocation($this->timetable, $paired);
        $this->assertDatabaseCount('goza_extinguisher_allocations', 2);
        $codes = $this->timetable->gozaExtinguisherAllocations()->orderBy('extinguisher_code')->pluck('extinguisher_code')->all();
        $this->assertSame(['EX-01', 'EX-02'], $codes);
    }
}
