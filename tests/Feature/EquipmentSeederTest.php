<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentLogisticsPlan;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Database\Seeders\StaffSeeder;
use Database\Seeders\TimetableSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UserSeeder::class);
        $this->seed(StaffSeeder::class);
        $this->seed(TimetableSeeder::class);
        $this->seed(LocationTypeSeeder::class);
        $this->seed(LocationSeeder::class);
    }

    /**
     * EquipmentSeederが機材および搬出入計画を正常に投入できること
     */
    public function test_equipment_seeder_creates_equipment_and_logistics_plans(): void
    {
        $this->seed(EquipmentSeeder::class);

        $this->assertSame(21, Equipment::count());
        $this->assertSame(4, Equipment::committee()->count());
        $this->assertSame(17, Equipment::rental()->count());
        $this->assertSame(39, EquipmentLogisticsPlan::count());

        $cone = Equipment::with(['plans', 'storageLocation'])->where('name', 'カラーコーン')->first();
        $this->assertNotNull($cone);
        $this->assertNull($cone->specification);
        $this->assertSame('committee', $cone->type);
        $this->assertSame(100, $cone->quantity);
        $this->assertTrue($cone->is_approximate_quantity);
        $this->assertSame('個', $cone->unit);
        $this->assertNotNull($cone->storage_location_id);
        $this->assertSame('番所地下倉庫', $cone->storageLocation?->name);
        $this->assertSame(10, $cone->display_order);
        $this->assertCount(18, $cone->plans);

        $firstConePlan = $cone->plans->firstWhere('title', '前日倉庫出し');
        $this->assertNotNull($firstConePlan);
        $this->assertSame('2027-10-09', $firstConePlan->target_date?->format('Y-m-d'));
        $this->assertSame('13:00', $firstConePlan->start_time);
        $this->assertSame('15:00', $firstConePlan->end_time);

        $lastConePlan = $cone->plans->firstWhere('title', '撤去・格納完了');
        $this->assertNotNull($lastConePlan);
        $this->assertSame('2027-10-11', $lastConePlan->target_date?->format('Y-m-d'));
        $this->assertSame('18:00', $lastConePlan->start_time);
        $this->assertSame('19:00', $lastConePlan->end_time);

        // レンタル資機材17品目の検証（数量はnull・単価カラムは持たず規格と単位を管理）
        $expectedRentals = [
            ['name' => 'パイプテント【天幕カラー】', 'specification' => '1.5k×2k', 'unit' => '張', 'display_order' => 20],
            ['name' => '横幕(三方)', 'specification' => '5k', 'unit' => '枚', 'display_order' => 30],
            ['name' => '横幕(一方)', 'specification' => '2k', 'unit' => '枚', 'display_order' => 40],
            ['name' => 'ウエイト', 'specification' => '20kg', 'unit' => '個', 'display_order' => 50],
            ['name' => '杭・養生ロープ', 'specification' => null, 'unit' => '組', 'display_order' => 60],
            ['name' => '大ハンマー', 'specification' => null, 'unit' => '本', 'display_order' => 70],
            ['name' => 'ベニヤテーブル', 'specification' => '1800×600 H700', 'unit' => '台', 'display_order' => 80],
            ['name' => '折りたたみイス', 'specification' => null, 'unit' => '脚', 'display_order' => 90],
            ['name' => 'コードリール', 'specification' => '30m', 'unit' => '個', 'display_order' => 100],
            ['name' => 'ダストボックス', 'specification' => 'ホワイト', 'unit' => '個', 'display_order' => 110],
            ['name' => '足踏み式給水設備', 'specification' => null, 'unit' => '台', 'display_order' => 120],
            ['name' => '給水タンク', 'specification' => null, 'unit' => '個', 'display_order' => 130],
            ['name' => '座卓テーブル', 'specification' => '1800×450 H300', 'unit' => '台', 'display_order' => 140],
            ['name' => '発電機', 'specification' => '3kVA', 'unit' => '台', 'display_order' => 150],
            ['name' => '消火器', 'specification' => '10型', 'unit' => '本', 'display_order' => 160],
            ['name' => 'プラシキ', 'specification' => null, 'unit' => '枚', 'display_order' => 170],
            ['name' => '電動かき氷機', 'specification' => null, 'unit' => '台', 'display_order' => 180],
        ];

        foreach ($expectedRentals as $expected) {
            $item = Equipment::where('name', $expected['name'])->first();
            $this->assertNotNull($item, "Missing rental equipment: {$expected['name']}");
            $this->assertSame($expected['specification'], $item->specification);
            $this->assertSame('rental', $item->type);
            $this->assertSame('leader_only', $item->checkout_rule);
            $this->assertNull($item->quantity);
            $this->assertFalse($item->is_approximate_quantity);
            $this->assertSame($expected['unit'], $item->unit);
            $this->assertNull($item->storage_location_id);
            $this->assertSame($expected['display_order'], $item->display_order);
        }

        // 数量0の4品目は対象外として登録されないこと
        foreach (['平台', '箱馬', '赤毛氈', 'パンチカーペット【赤】'] as $excludedName) {
            $this->assertDatabaseMissing('equipments', ['name' => $excludedName]);
        }

        $equipment = Equipment::with('plans')->where('name', '足踏み式給水設備')->first();
        $this->assertNotNull($equipment);
        $this->assertSame('rental', $equipment->type);
        $this->assertNull($equipment->quantity);
        $this->assertSame('台', $equipment->unit);
        $this->assertSame('給水用と排水用でポリタンク（20リットル）が４個付属', $equipment->description);

        $this->assertCount(21, $equipment->plans);

        // 立会必須ステップが6件（TT1/2で2件、TT4で2件、TT5で2件）あること
        $witnessSteps = $equipment->plans->where('witness_required', true);
        $this->assertCount(6, $witnessSteps);
        $witnessWithStaff = $witnessSteps->whereNotNull('witness_staff_id');
        $this->assertCount(2, $witnessWithStaff);
        foreach ($witnessWithStaff as $step) {
            $this->assertSame('佐藤 外亮', $step->witnessStaff?->name);
        }

        // 冪等性チェック: 2回目実行でも件数・計画件数が変わらないこと
        $this->seed(EquipmentSeeder::class);
        $this->assertSame(21, Equipment::count());
        $this->assertSame(39, EquipmentLogisticsPlan::count());

        // ござ市向け委員会所有資材（タープテント・タープテント用三方幕・ウエイト）が番所地下倉庫で登録され、パイプテント用横幕と分離されていること
        foreach (['goza_tarp_tent', 'goza_screen', 'goza_weight'] as $code) {
            $gozaEq = Equipment::with('storageLocation')->where('code', $code)->first();
            $this->assertNotNull($gozaEq);
            $this->assertSame('committee', $gozaEq->type);
            $this->assertTrue($gozaEq->is_purchasable_on_shortage);
            $this->assertSame('番所地下倉庫', $gozaEq->storageLocation?->name);
        }

        $pipeScreen = Equipment::where('name', '横幕(三方)')->firstOrFail();
        $this->assertSame('pipe_screen', $pipeScreen->category);
        $this->assertFalse($pipeScreen->category_enum->isAllowedForGozaRental());
    }
}
