<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentRentalPrice;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StaffSeeder::class);
        $this->seed(LocationTypeSeeder::class);
        $this->seed(LocationSeeder::class);
    }

    /**
     * EquipmentSeederが機材マスターを正常に投入でき、冪等であること
     */
    public function test_equipment_seeder_creates_equipment_idempotently(): void
    {
        $this->seed(EquipmentSeeder::class);

        $this->assertSame(30, Equipment::count());
        $this->assertSame(11, Equipment::committee()->count());
        $this->assertSame(18, Equipment::rental()->count());
        $this->assertSame(1, Equipment::personal()->count());

        $cone = Equipment::with('storageLocation')->where('name', 'カラーコーン')->first();
        $this->assertNotNull($cone);
        $this->assertNull($cone->specification);
        $this->assertSame('committee', $cone->type);
        $this->assertSame('個', $cone->unit);
        $this->assertNotNull($cone->storage_location_id);
        $this->assertSame('番所地下倉庫', $cone->storageLocation?->name);

        // 委員会備品8品目すべてに保管場所が必須設定されていること
        $this->assertSame(0, Equipment::committee()->whereNull('storage_location_id')->count());

        // レンタル資機材17品目の検証
        $expectedRentals = [
            ['name' => 'パイプテント【天幕カラー】', 'specification' => '1.5k×2k', 'unit' => '張'],
            ['name' => '横幕(三方)', 'specification' => '5k', 'unit' => '枚'],
            ['name' => '横幕(一方)', 'specification' => '2k', 'unit' => '枚'],
            ['name' => '鉄製ウエイト', 'specification' => '20kg', 'unit' => '個'],
            ['name' => '杭・養生ロープ', 'specification' => null, 'unit' => '組'],
            ['name' => '大ハンマー', 'specification' => null, 'unit' => '本'],
            ['name' => 'ベニヤテーブル', 'specification' => '1800×600 H700', 'unit' => '台'],
            ['name' => '折りたたみイス', 'specification' => null, 'unit' => '脚'],
            ['name' => 'コードリール', 'specification' => '30m', 'unit' => '個'],
            ['name' => 'ダストボックス', 'specification' => 'ホワイト', 'unit' => '個'],
            ['name' => '足踏み式給水設備', 'specification' => null, 'unit' => '台'],
            ['name' => '給水タンク', 'specification' => null, 'unit' => '個'],
            ['name' => '座卓テーブル', 'specification' => '1800×450 H300', 'unit' => '台'],
            ['name' => '発電機', 'specification' => '3kVA', 'unit' => '台'],
            ['name' => '消火器', 'specification' => '10型', 'unit' => '本'],
            ['name' => 'プラシキ', 'specification' => null, 'unit' => '枚'],
            ['name' => '電動かき氷機', 'specification' => null, 'unit' => '台'],
            ['name' => 'パイプテント【スリム】', 'specification' => '1kx1.5k', 'unit' => '張'],
        ];

        foreach ($expectedRentals as $expected) {
            $item = Equipment::where('name', $expected['name'])->first();
            $this->assertNotNull($item, "Missing rental equipment: {$expected['name']}");
            $this->assertSame($expected['specification'], $item->specification);
            $this->assertSame('rental', $item->type);
            $this->assertSame($expected['unit'], $item->unit);
            $this->assertNull($item->storage_location_id);
            $this->assertNull($item->owner_staff_id);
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

        // 個人持込機材（デッキブラシ）に所有者（ID:1）と保管場所（S&S駐車場）が紐づいていること
        $deckBrush = Equipment::with(['ownerStaff', 'storageLocation'])->where('code', 'deck_brush')->firstOrFail();
        $this->assertSame('personal', $deckBrush->type);
        $this->assertSame(1, $deckBrush->owner_staff_id);
        $this->assertNotNull($deckBrush->ownerStaff);
        $this->assertSame('S&S駐車場', $deckBrush->storageLocation?->name);

        // 冪等性チェック: 2回目実行でも件数が変わらないこと
        $this->seed(EquipmentSeeder::class);
        $this->assertSame(30, Equipment::count());

        $blueSheet = Equipment::with('storageLocation')->where('code', 'blue_sheet')->firstOrFail();
        $this->assertSame('committee', $blueSheet->type);
        $this->assertSame('枚', $blueSheet->unit);
        $this->assertSame('番所地下倉庫', $blueSheet->storageLocation?->name);

        $this->assertSame(17, EquipmentRentalPrice::count());
        $pipeTent = Equipment::where('code', 'pipe_tent_15x2')->firstOrFail();
        $this->assertSame(1, EquipmentRentalPrice::where('equipment_id', $pipeTent->id)->count());
        $price = EquipmentRentalPrice::where('equipment_id', $pipeTent->id)->firstOrFail();
        $this->assertSame(8000, $price->unit_price);
        $this->assertSame('2026-12-02', $price->revised_at?->format('Y-m-d'));
        $this->assertNull($price->notes);

        $cordReel = Equipment::where('code', 'rental_cord_reel')->firstOrFail();
        $cordReelPrice = EquipmentRentalPrice::where('equipment_id', $cordReel->id)->firstOrFail();
        $this->assertSame(1500, $cordReelPrice->unit_price);
        $this->assertSame('2026-12-12', $cordReelPrice->revised_at?->format('Y-m-d'));

        $shavedIce = Equipment::where('code', 'rental_shaved_ice')->firstOrFail();
        $shavedIcePrice = EquipmentRentalPrice::where('equipment_id', $shavedIce->id)->firstOrFail();
        $this->assertSame(20000, $shavedIcePrice->unit_price);
        $this->assertSame('2026-12-12', $shavedIcePrice->revised_at?->format('Y-m-d'));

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

        // ござ市向け委員会備品（タープテント・タープテント用三方幕・ウエイトは番所地下倉庫、指定ゴミ袋45L/70Lはコミュニティルーム）が登録されていること
        foreach (['goza_tarp_tent', 'goza_screen', 'goza_weight'] as $code) {
            $gozaEq = Equipment::with('storageLocation')->where('code', $code)->first();
            $this->assertNotNull($gozaEq);
            $this->assertSame('committee', $gozaEq->type);
            $this->assertSame('番所地下倉庫', $gozaEq->storageLocation?->name);
        }

        foreach (['goza_garbage_bag_45l', 'goza_garbage_bag_70l'] as $code) {
            $bagEq = Equipment::with('storageLocation')->where('code', $code)->firstOrFail();
            $this->assertSame('committee', $bagEq->type);
            $this->assertSame('枚', $bagEq->unit);
            $this->assertSame('コミュニティルーム', $bagEq->storageLocation?->name);
        }
    }
}
