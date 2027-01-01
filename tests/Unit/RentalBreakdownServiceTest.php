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

        // PDFページ分割: 動的幅計算により3グループ・計5列がA4横1ページ（283mm以内）に収まる
        $pages = $service->buildPdfPages($matrix);
        $this->assertCount(1, $pages);
        $this->assertTrue($pages[0]->isFirstPage);
        $this->assertCount(5, $pages[0]->columns);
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

        $makeGroup = function (string $subLabel, string $name, int $boothCount, int $order, string $headerBottom) use ($edition, $tent): RentalBreakdownGroup {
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
                $attach[$booth->id] = [
                    'display_order' => $i * 10,
                    'is_visible' => true,
                    'custom_header_top' => "{$name}_{$i}",
                    'custom_header_bottom' => $headerBottom,
                ];
            }
            $group->boothFacilityMasters()->attach($attach);

            return $group;
        };

        $makeGroup('◆A', 'グループA', 2, 10, '特設出展ブース詳細ラベル見出し');
        $makeGroup('◆B', 'グループB', 6, 20, '特設出展ブース詳細ラベル見出し');
        $makeGroup('◆C', 'グループC', 2, 30, '特設出展ブース詳細ラベル見出し');

        $service = app(RentalBreakdownService::class);
        $matrix = $service->buildMatrix($edition);
        $pages = $service->buildPdfPages($matrix, 'density-normal');

        $this->assertGreaterThanOrEqual(2, count($pages));
        $this->assertTrue($pages[0]->isFirstPage);
        $this->assertFalse($pages[1]->isFirstPage);
        $this->assertArrayHasKey('name', $pages[0]->fixedWidths);
        $this->assertArrayHasKey('spec', $pages[0]->fixedWidths);
        $this->assertArrayNotHasKey('spec', $pages[1]->fixedWidths);

        // 全ページの合計実描画幅が A4横印字幅 283mm 以内であること
        $allRenderedColHeaders = [];
        foreach ($pages as $page) {
            $fixedOuter = array_sum(array_map(
                static fn (float $cssMm): float => $cssMm + RentalBreakdownService::PDF_CELL_BOX_OVERHEAD_MM,
                $page->fixedWidths
            ));
            $dynOuter = array_sum(array_column($page->columnWidths, 'outer_mm'));
            $this->assertLessThanOrEqual(RentalBreakdownService::PDF_PRINTABLE_WIDTH_MM + 0.1, $fixedOuter + $dynOuter);
            $this->assertCount(count($page->columns), $page->columnWidths);
            foreach ($page->columns as $col) {
                $allRenderedColHeaders[] = $col->headerTop;
            }
        }

        // 全10列が漏れなく出現し、グループ境界を跨いで連続詰めされること
        $this->assertCount(10, $allRenderedColHeaders);
        $this->assertStringContainsString('（続き）', $pages[1]->groupSummaryLabel);
    }

    public function test_hidden_item_excluded_from_columns_but_counted_in_totals_and_custom_headers(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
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
        EquipmentRentalPrice::create(['equipment_id' => $tent->id, 'unit_price' => 8000, 'revised_at' => '2026-10-01']);
        EquipmentRentalPrice::create(['equipment_id' => $table->id, 'unit_price' => 1200, 'revised_at' => '2026-10-01']);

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
            'quantity' => 5,
            'unit_price' => 8000,
            'display_order' => 10,
        ]);

        $bVisible = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => '表示ブース',
            'category' => BoothFacilityCategory::SpecialEvent->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $bVisible->id, 'equipment_id' => $tent->id, 'quantity' => 2]);

        $bHidden = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => '非表示ブース',
            'category' => BoothFacilityCategory::SpecialEvent->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $bHidden->id, 'equipment_id' => $tent->id, 'quantity' => 3]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $bHidden->id, 'equipment_id' => $table->id, 'quantity' => 4]);

        $bPartial = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => '片方カスタム',
            'notes' => '元メモ',
            'category' => BoothFacilityCategory::SpecialEvent->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $bPartial->id, 'equipment_id' => $table->id, 'quantity' => 1]);

        $group = RentalBreakdownGroup::factory()->create([
            'festival_edition_id' => $edition->id,
            'sub_label' => '◆特設',
            'name' => '混在テスト',
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
            'show_summary_column' => true,
        ]);
        $group->boothFacilityMasters()->attach([
            $bVisible->id => [
                'display_order' => 10,
                'is_visible' => true,
                'custom_header_top' => 'カスタム1段目',
                'custom_header_bottom' => 'カスタム2段目',
            ],
            $bHidden->id => [
                'display_order' => 20,
                'is_visible' => false,
                'custom_header_top' => '非表示列',
                'custom_header_bottom' => null,
            ],
            $bPartial->id => [
                'display_order' => 30,
                'is_visible' => true,
                'custom_header_top' => '上段だけ指定',
                'custom_header_bottom' => null,
            ],
        ]);

        // グループ内全件非表示＋グループ計列ありのグループ
        $bOnlyHidden = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => '全非表示配下',
            'category' => BoothFacilityCategory::SpecialEvent->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $bOnlyHidden->id, 'equipment_id' => $table->id, 'quantity' => 2]);

        $allHiddenGroup = RentalBreakdownGroup::factory()->create([
            'festival_edition_id' => $edition->id,
            'sub_label' => '◆隠',
            'name' => '計列のみ',
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
            'show_summary_column' => true,
            'display_order' => 20,
        ]);
        $allHiddenGroup->boothFacilityMasters()->attach([
            $bOnlyHidden->id => [
                'display_order' => 10,
                'is_visible' => false,
            ],
        ]);

        $service = app(RentalBreakdownService::class);
        $matrix = $service->buildMatrix($edition);

        // 非表示ブースの個別列は存在しない
        $colKeys = array_map(static fn ($c): string => $c->key, $matrix->columns);
        $this->assertNotContains('master_'.$group->id.'_'.$bHidden->id, $colKeys);
        $this->assertNotContains('master_'.$allHiddenGroup->id.'_'.$bOnlyHidden->id, $colKeys);

        // グループ計列には非表示ブース分も合算される (tent 2+3=5*8000=40000, table 4+1=5*1200=6000 => 46000)
        $summaryCol = collect($matrix->columns)->firstWhere('key', 'group_'.$group->id);
        $this->assertNotNull($summaryCol);
        $this->assertSame(46000, $summaryCol->equipmentSubtotal);

        // 全件非表示グループもグループ計列は表示され数量が計上される (table 2*1200=2400)
        $allHiddenSummary = collect($matrix->columns)->firstWhere('key', 'group_'.$allHiddenGroup->id);
        $this->assertNotNull($allHiddenSummary);
        $this->assertSame(2400, $allHiddenSummary->equipmentSubtotal);

        // 品目行の内訳合計・差分にも非表示分が反映（発注5 - 内訳(2+3) = 差分0）
        $tentRow = collect($matrix->equipmentRows)->firstWhere('equipmentId', $tent->id);
        $this->assertSame(5, $tentRow->breakdownTotalQuantity);
        $this->assertSame(0, $tentRow->quantityDiff);

        // 発注未登録だが非表示アイテムのみで使用されているテーブルも末尾補完される
        $tableRow = collect($matrix->equipmentRows)->firstWhere('equipmentId', $table->id);
        $this->assertNotNull($tableRow);
        $this->assertSame(7, $tableRow->breakdownTotalQuantity);

        // カスタム表示名（両方・片方フォールバック）
        $visibleCol = collect($matrix->columns)->firstWhere('key', 'master_'.$group->id.'_'.$bVisible->id);
        $this->assertSame('カスタム1段目', $visibleCol->headerTop);
        $this->assertSame('カスタム2段目', $visibleCol->headerBottom);

        $partialCol = collect($matrix->columns)->firstWhere('key', 'master_'.$group->id.'_'.$bPartial->id);
        $this->assertSame('上段だけ指定', $partialCol->headerTop);
        $this->assertSame('元メモ', $partialCol->headerBottom);
    }

    public function test_pdf_dynamic_column_widths_vary_by_header_length(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $tent = Equipment::factory()->create([
            'name' => 'テント',
            'type' => EquipmentType::Rental->value,
            'unit' => '張',
        ]);
        EquipmentRentalPrice::create(['equipment_id' => $tent->id, 'unit_price' => 8000, 'revised_at' => '2026-10-01']);

        $bShort = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => '短い',
            'category' => BoothFacilityCategory::SpecialEvent->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        $bLong = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => 'とても長い見出しラベル',
            'category' => BoothFacilityCategory::SpecialEvent->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $bShort->id, 'equipment_id' => $tent->id, 'quantity' => 1]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $bLong->id, 'equipment_id' => $tent->id, 'quantity' => 1]);

        $group = RentalBreakdownGroup::factory()->create([
            'festival_edition_id' => $edition->id,
            'display_mode' => RentalBreakdownDisplayMode::Expand->value,
            'show_summary_column' => false,
        ]);
        $group->boothFacilityMasters()->attach([
            $bShort->id => [
                'display_order' => 10,
                'is_visible' => true,
                'custom_header_top' => 'A',
                'custom_header_bottom' => 'B',
            ],
            $bLong->id => [
                'display_order' => 20,
                'is_visible' => true,
                'custom_header_top' => '水浅青果株式会社',
                'custom_header_bottom' => 'フレッシュフルーツジュース・生搾りドリンク',
            ],
        ]);

        $service = app(RentalBreakdownService::class);
        $matrix = $service->buildMatrix($edition);
        $pages = $service->buildPdfPages($matrix, 'density-normal');

        $this->assertCount(1, $pages);
        $this->assertCount(2, $pages[0]->columnWidths);
        $this->assertLessThan($pages[0]->columnWidths[1]['outer_mm'], $pages[0]->columnWidths[0]['outer_mm']);
    }
}
