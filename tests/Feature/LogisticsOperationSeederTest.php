<?php

namespace Tests\Feature;

use App\Models\FestivalEdition;
use App\Models\LogisticsOperation;
use App\Models\LogisticsOperationItem;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\FestivalEditionSeeder;
use Database\Seeders\LaneSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Database\Seeders\LogisticsOperationSeeder;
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
            LaneSeeder::class,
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

        // Idempotency check
        $this->seed(LogisticsOperationSeeder::class);
        $this->assertSame($totalOpsBefore, LogisticsOperation::count());
        $this->assertSame($totalItemsBefore, LogisticsOperationItem::count());
    }

    public function test_database_seeder_populates_logistics_operations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, LogisticsOperation::count());
        $this->assertGreaterThan(0, LogisticsOperationItem::count());
    }
}
