<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentRentalPrice;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LocationTypeSeeder::class);
        $this->seed(LocationSeeder::class);
    }

    /**
     * EquipmentSeederが機材マスターを正常に投入でき、冪等であること
     */
    public function test_equipment_seeder_creates_equipment_idempotently(): void
    {
        $this->seed(EquipmentSeeder::class);

        $this->assertSame(26, Equipment::count());
        $this->assertSame(8, Equipment::committee()->count());
        $this->assertSame(17, Equipment::rental()->count());
        $this->assertSame(1, Equipment::personal()->count());

        $cone = Equipment::with('storageLocation')->where('name', 'カラーコーン')->first();
        $this->assertNotNull($cone);
        $this->assertNull($cone->specification);
        $this->assertSame('committee', $cone->type);
        $this->assertSame('個', $cone->unit);
        $this->assertNotNull($cone->storage_location_id);
        $this->assertSame('番所地下倉庫', $cone->storageLocation?->name);
        $this->assertSame(10, $cone->display_order);

        // レンタル資機材17品目の検証（数量はnull・単価カラムは持たず規格と単位を管理）
        $expectedRentals = [
            ['name' => 'パイプテント【天幕カラー】', 'specification' => '1.5k×2k', 'unit' => '張', 'display_order' => 20],
            ['name' => '横幕(三方)', 'specification' => '5k', 'unit' => '枚', 'display_order' => 30],
            ['name' => '横幕(一方)', 'specification' => '2k', 'unit' => '枚', 'display_order' => 40],
            ['name' => '鉄製ウエイト', 'specification' => '20kg', 'unit' => '個', 'display_order' => 50],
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
            $this->assertSame($expected['unit'], $item->unit);
            $this->assertNull($item->storage_location_id);
            $this->assertSame($expected['display_order'], $item->display_order);
        }

        // 数量0の4品目は対象外として登録されないこと
        foreach (['平台', '箱馬', '赤毛氈', 'パンチカーペット【赤】'] as $excludedName) {
            $this->assertDatabaseMissing('equipments', ['name' => $excludedName]);
        }

        $equipment = Equipment::where('name', '足踏み式給水設備')->first();
        $this->assertNotNull($equipment);
        $this->assertSame('rental', $equipment->type);
        $this->assertSame('台', $equipment->unit);
        $this->assertSame('給水用と排水用でポリタンク（20リットル）が４個付属', $equipment->description);

        // 冪等性チェック: 2回目実行でも件数が変わらないこと
        $this->seed(EquipmentSeeder::class);
        $this->assertSame(26, Equipment::count());

        $ironWeight = Equipment::where('code', 'rental_weight_20kg')->firstOrFail();
        $this->assertSame('鉄製ウエイト', $ironWeight->name);
        $this->assertSame('pipe_tent', $ironWeight->category);

        $pipeTent = Equipment::where('code', 'pipe_tent_15x2')->firstOrFail();
        $this->assertSame(1, EquipmentRentalPrice::where('equipment_id', $pipeTent->id)->count());
        $price = EquipmentRentalPrice::where('equipment_id', $pipeTent->id)->firstOrFail();
        $this->assertSame(8000, $price->unit_price);
        $this->assertSame('2026-12-02', $price->revised_at?->format('Y-m-d'));
        $this->assertNull($price->note);

        // 安全設備・コーン配置図集計用の固定コード機材が committee で登録されていること
        foreach ([
            Equipment::CODE_SAFETY_CONE_WEIGHT,
            Equipment::CODE_SAFETY_CONE_BAR,
            Equipment::CODE_SAFETY_BARRICADE_A,
            Equipment::CODE_SAFETY_BARRICADE_RESIN,
        ] as $safetyCode) {
            $safetyEq = Equipment::where('code', $safetyCode)->first();
            $this->assertNotNull($safetyEq);
            $this->assertSame('committee', $safetyEq->type);
        }

        // ござ市向け委員会所有資材（タープテント・タープテント用三方幕・ウエイト）が番所地下倉庫で登録され、パイプテント用横幕と分離されていること
        foreach (['goza_tarp_tent', 'goza_screen', 'goza_weight'] as $code) {
            $gozaEq = Equipment::with('storageLocation')->where('code', $code)->first();
            $this->assertNotNull($gozaEq);
            $this->assertSame('committee', $gozaEq->type);
            $this->assertSame('番所地下倉庫', $gozaEq->storageLocation?->name);
        }

        $pipeScreen = Equipment::where('name', '横幕(三方)')->firstOrFail();
        $this->assertSame('pipe_screen', $pipeScreen->category);
        $this->assertFalse($pipeScreen->category_enum->isAllowedForGozaRental());
    }
}
