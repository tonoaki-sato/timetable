<?php

namespace Tests\Feature;

use App\Enums\LogisticsOperationStatus;
use App\Models\FestivalEdition;
use App\Models\LogisticsOperation;
use App\Models\LogisticsOperationItem;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\FestivalEditionSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Database\Seeders\LogisticsOperationSeeder;
use Database\Seeders\SectionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogisticsOperationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_logistics_operation_seeder_populates_standard_operations_idempotently(): void
    {
        $this->seed([
            FestivalEditionSeeder::class,
            LocationTypeSeeder::class,
            LocationSeeder::class,
            SectionSeeder::class,
            EquipmentSeeder::class,
        ]);

        $this->seed(LogisticsOperationSeeder::class);

        $editions = FestivalEdition::all();
        $this->assertGreaterThan(0, $editions->count());

        foreach ($editions as $edition) {
            $count = LogisticsOperation::where('festival_edition_id', $edition->id)->count();
            $this->assertSame(13, $count);
        }

        $totalOpsBefore = LogisticsOperation::count();
        $totalItemsBefore = LogisticsOperationItem::count();
        $this->assertGreaterThan(0, $totalItemsBefore);

        $edition2027 = FestivalEdition::where('year', 2027)->firstOrFail();
        $op2027VendorReceive = LogisticsOperation::where('festival_edition_id', $edition2027->id)
            ->where('source_key', 'std_pre_vendor_receive')
            ->firstOrFail();
        $this->assertSame(LogisticsOperationStatus::Completed->value, $op2027VendorReceive->status);

        $opVendorFull = LogisticsOperation::where('festival_edition_id', $edition2027->id)
            ->where('source_key', 'std_d1m_vendor_full')
            ->firstOrFail();
        $ironWeightItem = LogisticsOperationItem::where('logistics_operation_id', $opVendorFull->id)
            ->where('item_name', '鉄製ウエイト')
            ->first();
        $this->assertNotNull($ironWeightItem);
        $this->assertNotNull($ironWeightItem->equipment_id);

        // Idempotency check
        $this->seed(LogisticsOperationSeeder::class);
        $this->assertSame($totalOpsBefore, LogisticsOperation::count());
        $this->assertSame($totalItemsBefore, LogisticsOperationItem::count());
        $this->assertSame(
            LogisticsOperationStatus::Completed->value,
            $op2027VendorReceive->fresh()->status
        );
    }

    public function test_database_seeder_populates_logistics_operations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, LogisticsOperation::count());
        $this->assertGreaterThan(0, LogisticsOperationItem::count());
    }
}
