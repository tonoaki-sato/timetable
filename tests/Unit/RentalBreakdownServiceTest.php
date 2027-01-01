<?php

namespace Tests\Unit;

use App\Enums\BoothFacilityCategory;
use App\Enums\EquipmentType;
use App\Enums\ParticipationDay;
use App\Enums\RentalBreakdownAggregationMode;
use App\Enums\RentalBreakdownDisplayMode;
use App\Enums\RentalLineType;
use App\Models\BoothFacilityMaster;
use App\Models\BoothFacilityMasterEquipment;
use App\Models\Equipment;
use App\Models\EquipmentRentalPrice;
use App\Models\FestivalEdition;
use App\Models\RentalBreakdownGroup;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
use App\Models\Timetable;
use App\Services\Rental\RentalBreakdownService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalBreakdownServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_expand_and_aggregate_and_goza_peak_day_calculation(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'target_date' => '2026-10-10',
        ]);
        Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'target_date' => '2026-10-11',
        ]);

        $tent = Equipment::factory()->create([
            'name' => 'パイプテント',
            'type' => EquipmentType::Rental->value,
            'unit' => '張',
        ]);
        $table = Equipment::factory()->create([
            'name' => 'ベニヤテーブル',
            'type' => EquipmentType::Rental->value,
            'unit' => '台',
        ]);
        $handwash = Equipment::factory()->create([
            'name' => '足踏み式給水設備',
            'type' => EquipmentType::Rental->value,
            'unit' => '台',
        ]);
        EquipmentRentalPrice::create(['equipment_id' => $tent->id, 'unit_price' => 8000, 'revised_at' => '2026-10-01']);
        EquipmentRentalPrice::create(['equipment_id' => $table->id, 'unit_price' => 1200, 'revised_at' => '2026-10-01']);
        EquipmentRentalPrice::create(['equipment_id' => $handwash->id, 'unit_price' => 10000, 'revised_at' => '2026-10-01']);

        $order = RentalOrder::create([
            'festival_edition_id' => $edition->id,
            'vendor_name' => 'テスト業者',
            'tax_rate' => 10.0,
        ]);
        RentalOrderLine::create([
            'rental_order_id' => $order->id,
            'line_type' => RentalLineType::Equipment->value,
            'equipment_id' => $tent->id,
            'name' => $tent->name,
            'unit' => '張',
            'quantity' => 5, // 内訳合計は3 → 差分+2
            'unit_price' => 8000,
            'display_order' => 10,
        ]);

        // 個別展開グループ（ブース2件）
        $b1 = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => 'ブース1',
            'category' => BoothFacilityCategory::CorporateBooth->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $b1->id, 'equipment_id' => $tent->id, 'quantity' => 1]);
        $b2 = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => 'ブース2',
            'category' => BoothFacilityCategory::CorporateBooth->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $b2->id, 'equipment_id' => $tent->id, 'quantity' => 2]);

        $expandGroup = RentalBreakdownGroup::factory()->create([
            'festival_edition_id' => $edition->id,
            'sub_label' => '◆企業',
            'name' => '北川駐車場',
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
            'aggregation_mode' => RentalBreakdownAggregationMode::Sum->value,
            'show_summary_column' => true,
            'display_order' => 10,
        ]);
        $expandGroup->boothFacilityMasters()->attach([
            $b1->id => ['display_order' => 10],
            $b2->id => ['display_order' => 20],
        ]);

        // 1列合算グループ（給水設備2件）
        $w1 = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => '給水設備①',
            'category' => BoothFacilityCategory::WaterSupply->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $w1->id, 'equipment_id' => $handwash->id, 'quantity' => 1]);
        $w2 = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => '給水設備②',
            'category' => BoothFacilityCategory::WaterSupply->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $w2->id, 'equipment_id' => $handwash->id, 'quantity' => 1]);

        $aggGroup = RentalBreakdownGroup::factory()->create([
            'festival_edition_id' => $edition->id,
            'sub_label' => '実行委員会',
            'name' => '保守(設備管理)',
            'display_mode' => RentalBreakdownDisplayMode::Aggregate->value,
            'aggregation_mode' => RentalBreakdownAggregationMode::Sum->value,
            'show_summary_column' => false,
            'display_order' => 20,
        ]);
        $aggGroup->boothFacilityMasters()->attach([
            $w1->id => ['display_order' => 10],
            $w2->id => ['display_order' => 20],
        ]);

        // ござ市自動対象グループ（日別ピーク）
        $g1 = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => 'ござ市1日目',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'participation_days' => ParticipationDay::Day1->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $g1->id, 'equipment_id' => $table->id, 'quantity' => 4]);
        $g2 = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => 'ござ市2日目',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'participation_days' => ParticipationDay::Day2->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $g2->id, 'equipment_id' => $table->id, 'quantity' => 7]);
        $gBoth = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => 'ござ市両日',
            'category' => BoothFacilityCategory::GozaCookedFood->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $gBoth->id, 'equipment_id' => $table->id, 'quantity' => 2]);

        $gozaGroup = RentalBreakdownGroup::factory()->create([
            'festival_edition_id' => $edition->id,
            'sub_label' => '※ござ市',
            'name' => '出店者用貸与品',
            'display_mode' => RentalBreakdownDisplayMode::Aggregate->value,
            'aggregation_mode' => RentalBreakdownAggregationMode::PeakDay->value,
            'show_summary_column' => false,
            'auto_include_goza' => true,
            'display_order' => 30,
        ]);

        // 未所属マスター
        $unassigned = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => '未所属ブースZ',
            'category' => BoothFacilityCategory::SpecialEvent->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $unassigned->id, 'equipment_id' => $tent->id, 'quantity' => 1]);

        $service = app(RentalBreakdownService::class);
        $matrix = $service->buildMatrix($edition);

        // 個別展開グループ計列 = 3張 * 8,000 = 24,000
        $expandSumCol = collect($matrix->columns)->firstWhere('key', 'group_'.$expandGroup->id);
        $this->assertSame(24000, $expandSumCol->equipmentSubtotal);
        $this->assertSame(2400, $expandSumCol->taxAmount);
        $this->assertSame(26400, $expandSumCol->totalInclTax);

        // 1列合算グループ = 2台 * 10,000 = 20,000
        $aggCol = collect($matrix->columns)->firstWhere('key', 'group_agg_'.$aggGroup->id);
        $this->assertSame(20000, $aggCol->equipmentSubtotal);

        // ござ市ピーク: max(4+2, 7+2) = 9台 * 1,200 = 10,800
        $gozaCol = collect($matrix->columns)->firstWhere('key', 'group_agg_'.$gozaGroup->id);
        $this->assertSame(10800, $gozaCol->equipmentSubtotal);

        // 発注(5) vs 内訳(3) 差分検知
        $tentRow = collect($matrix->equipmentRows)->firstWhere('equipmentId', $tent->id);
        $this->assertSame(2, $tentRow->quantityDiff);

        // 未所属検知（ござ市はauto_include_gozaで所属済み扱いなので未所属ブースZのみ）
        $this->assertCount(1, $matrix->unassignedMasters);
        $this->assertSame('未所属ブースZ', $matrix->unassignedMasters[0]['name']);

        // PDFページ分割: 3グループ・計5列（1p上限4列） → 2ページ
        $pages = $service->buildPdfPages($matrix);
        $this->assertCount(2, $pages);
        $this->assertTrue($pages[0]->isFirstPage);
        $this->assertFalse($pages[1]->isFirstPage);
    }

    public function test_build_pdf_pages_packs_columns_continuously_across_groups(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $tent = Equipment::factory()->create([
            'name' => 'パイプテント',
            'type' => EquipmentType::Rental->value,
            'unit' => '張',
        ]);
        EquipmentRentalPrice::create(['equipment_id' => $tent->id, 'unit_price' => 8000, 'revised_at' => '2026-10-01']);

        $makeGroup = function (string $subLabel, string $name, int $boothCount, int $order) use ($edition, $tent): RentalBreakdownGroup {
            $group = RentalBreakdownGroup::factory()->create([
                'festival_edition_id' => $edition->id,
                'sub_label' => $subLabel,
                'name' => $name,
                'display_mode' => RentalBreakdownDisplayMode::Expand->value,
                'show_summary_column' => false,
                'display_order' => $order,
            ]);

            $attach = [];
            for ($i = 1; $i <= $boothCount; $i++) {
                $booth = BoothFacilityMaster::create([
                    'festival_edition_id' => $edition->id,
                    'name' => "{$name}_{$i}",
                    'category' => BoothFacilityCategory::SpecialEvent->value,
                    'participation_days' => ParticipationDay::Both->value,
                ]);
                BoothFacilityMasterEquipment::create([
                    'booth_facility_master_id' => $booth->id,
                    'equipment_id' => $tent->id,
                    'quantity' => 1,
                ]);
                $attach[$booth->id] = ['display_order' => $i * 10];
            }
            $group->boothFacilityMasters()->attach($attach);

            return $group;
        };

        $makeGroup('◆A', 'グループA', 2, 10);
        $makeGroup('◆B', 'グループB', 6, 20);
        $makeGroup('◆C', 'グループC', 2, 30);

        $service = app(RentalBreakdownService::class);
        $matrix = $service->buildMatrix($edition);
        $pages = $service->buildPdfPages($matrix);

        $this->assertCount(2, $pages);

        $this->assertTrue($pages[0]->isFirstPage);
        $this->assertCount(4, $pages[0]->columns);
        $this->assertSame('◆A グループA ／ ◆B グループB', $pages[0]->groupSummaryLabel);
        $this->assertSame(
            ['グループA_1', 'グループA_2', 'グループB_1', 'グループB_2'],
            array_map(static fn ($col): string => $col->headerTop, $pages[0]->columns)
        );

        $this->assertFalse($pages[1]->isFirstPage);
        $this->assertCount(6, $pages[1]->columns);
        $this->assertSame('◆B グループB（続き） ／ ◆C グループC', $pages[1]->groupSummaryLabel);
        $this->assertSame(
            ['グループB_3', 'グループB_4', 'グループB_5', 'グループB_6', 'グループC_1', 'グループC_2'],
            array_map(static fn ($col): string => $col->headerTop, $pages[1]->columns)
        );
    }
}
