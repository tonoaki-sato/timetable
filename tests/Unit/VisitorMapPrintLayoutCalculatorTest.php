<?php

namespace Tests\Unit;

use App\Enums\VisitorMap\VisitorMapLayoutTemplate;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use App\Models\VisitorMapSpot;
use App\Services\VisitorMap\VisitorMapPrintLayoutCalculator;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

class VisitorMapPrintLayoutCalculatorTest extends TestCase
{
    public function test_two_side_split_generates_north_and_south_pages_within_bounds(): void
    {
        $map = new VisitorMap([
            'title' => '第34回 テストマップ',
            'layout_template' => VisitorMapLayoutTemplate::TwoSideSplit,
            'paper_size' => VisitorMapPaperSize::A3,
        ]);

        $spots = new Collection;
        for ($i = 1; $i <= 34; $i++) {
            $spot = new VisitorMapSpot([
                'id' => $i,
                'pin_number' => $i,
                'name' => "北側店舗{$i}",
                'map_section' => VisitorMapSection::North,
                'show_in_card_list' => true,
            ]);
            $spot->setRelation('category', null);
            $spots->push($spot);
        }
        for ($i = 35; $i <= 74; $i++) {
            $spot = new VisitorMapSpot([
                'id' => $i,
                'pin_number' => $i,
                'name' => "南側店舗{$i}",
                'map_section' => VisitorMapSection::South,
                'show_in_card_list' => true,
            ]);
            $spot->setRelation('category', null);
            $spots->push($spot);
        }
        $map->setRelation('spots', $spots);

        $calculator = new VisitorMapPrintLayoutCalculator;
        $dto = $calculator->calculate($map);

        $this->assertCount(2, $dto->pages);
        $this->assertSame('north', $dto->pages[0]['section']);
        $this->assertSame('south', $dto->pages[1]['section']);
        $this->assertCount(34, $dto->pages[0]['cards']);
        $this->assertCount(40, $dto->pages[1]['cards']);

        $contentW = $dto->pageWidthPt - $dto->marginPt * 2.0;
        foreach ($dto->pages as $page) {
            foreach ($page['cards'] as $card) {
                $this->assertGreaterThanOrEqual(0.0, $card['x']);
                $this->assertLessThanOrEqual($contentW + 0.5, $card['x'] + $card['width']);
            }
        }
    }

    public function test_surround_and_bottom_grid_layouts_produce_single_page_within_bounds(): void
    {
        $calculator = new VisitorMapPrintLayoutCalculator;

        foreach ([VisitorMapLayoutTemplate::Surround6Col, VisitorMapLayoutTemplate::BottomGrid4Col] as $template) {
            $map = new VisitorMap([
                'title' => 'レイアウト検証',
                'layout_template' => $template,
                'paper_size' => VisitorMapPaperSize::B4,
            ]);

            $spots = new Collection;
            for ($i = 1; $i <= 16; $i++) {
                $spot = new VisitorMapSpot([
                    'id' => $i,
                    'pin_number' => $i,
                    'name' => "店舗{$i}",
                    'map_section' => VisitorMapSection::North,
                    'show_in_card_list' => true,
                ]);
                $spot->setRelation('category', null);
                $spots->push($spot);
            }
            $map->setRelation('spots', $spots);

            $dto = $calculator->calculate($map);
            $this->assertCount(1, $dto->pages);
            $this->assertCount(16, $dto->pages[0]['cards']);
        }
    }
}
