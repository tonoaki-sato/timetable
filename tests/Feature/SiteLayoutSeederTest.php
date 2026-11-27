<?php

namespace Tests\Feature;

use App\Enums\BoothCategory;
use App\Enums\LayoutItemType;
use App\Models\LayoutItem;
use App\Models\Timetable;
use App\Models\Vendor;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FestivalEditionSeeder;
use Database\Seeders\LaneSeeder;
use Database\Seeders\LayoutAreaSeeder;
use Database\Seeders\SiteLayoutSeeder;
use Database\Seeders\StaffSeeder;
use Database\Seeders\TimetableSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteLayoutSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_layout_seeder_creates_empty_goza_slots_without_dummy_vendors(): void
    {
        $this->seed([
            UserSeeder::class,
            StaffSeeder::class,
            LaneSeeder::class,
            FestivalEditionSeeder::class,
            TimetableSeeder::class,
            LayoutAreaSeeder::class,
            SiteLayoutSeeder::class,
        ]);

        $this->assertSame(0, Vendor::count());
        $this->assertSame(0, LayoutItem::whereNotNull('vendor_id')->count());

        $timetablesCount = Timetable::count();
        $this->assertGreaterThan(0, $timetablesCount);

        // 各タイムテーブルに施設12件、特設/駐車場枠13件、ござ市A/B空き枠81件（計106件）が作成されること
        $this->assertSame(12 * $timetablesCount, LayoutItem::where('item_type', LayoutItemType::Facility->value)->count());
        $this->assertSame(
            13 * $timetablesCount,
            LayoutItem::where('item_type', LayoutItemType::Booth->value)
                ->whereIn('category', [BoothCategory::CorporateBooth->value, BoothCategory::SpecialEvent->value])
                ->count()
        );

        $gozaSlotsQuery = LayoutItem::where('item_type', LayoutItemType::Booth->value)
            ->whereIn('category', [BoothCategory::GozaOutdoorCooking->value, BoothCategory::GozaCookedFood->value]);

        $this->assertSame(81 * $timetablesCount, (clone $gozaSlotsQuery)->count());
        $this->assertSame(0, (clone $gozaSlotsQuery)->whereNotNull('name')->count());
        $this->assertSame(0, (clone $gozaSlotsQuery)->whereNotNull('notes')->count());

        // 赤枠/緑枠区分とランドマークが保持されていること
        $firstTimetable = Timetable::firstOrFail();
        $a01 = LayoutItem::whereHas('layoutMap', static fn ($q) => $q->where('timetable_id', $firstTimetable->id))
            ->where('code', 'A01')
            ->firstOrFail();
        $this->assertNull($a01->name);
        $this->assertNull($a01->vendor_id);
        $this->assertSame('家本ビル/マイバスケット前', $a01->location_description);

        $a04 = LayoutItem::whereHas('layoutMap', static fn ($q) => $q->where('timetable_id', $firstTimetable->id))
            ->where('code', 'A04')
            ->firstOrFail();
        $this->assertSame(BoothCategory::GozaOutdoorCooking->value, $a04->category);

        // 特設・駐車場ブース名と施設名は保持されること
        $this->assertDatabaseHas('layout_items', ['code' => 'W-01', 'name' => '給水設備①（手洗い）']);
        $this->assertDatabaseHas('layout_items', ['code' => 'KC-01', 'name' => 'ハングリータイガー', 'vendor_id' => null]);
    }

    public function test_database_seeder_seeds_2026_goza_roster_and_keeps_2027_slots_empty(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(61, Vendor::count());

        $timetables2026 = Timetable::all()->filter(
            static fn (Timetable $t): bool => in_array($t->target_date?->format('Y-m-d'), ['2026-10-11', '2026-10-12'], true)
        );
        $this->assertCount(2, $timetables2026);

        $assigned2026Count = LayoutItem::whereHas(
            'layoutMap',
            static fn ($q) => $q->whereIn('timetable_id', $timetables2026->pluck('id')->all())
        )
            ->whereNotNull('vendor_id')
            ->count();
        $this->assertSame(156, $assigned2026Count);

        $otherTimetables = Timetable::whereNotIn('id', $timetables2026->pluck('id')->all())->pluck('id')->all();
        $assignedOtherCount = LayoutItem::whereHas(
            'layoutMap',
            static fn ($q) => $q->whereIn('timetable_id', $otherTimetables)
        )
            ->whereNotNull('vendor_id')
            ->count();
        $this->assertSame(0, $assignedOtherCount);
    }
}
