<?php

namespace Tests\Unit;

use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaMemberType;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaFeeMaster;
use App\Models\GozaRentalItem;
use App\Services\GozaFeeCalculatorService;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\GozaMasterSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Database\Seeders\StaffSeeder;
use Database\Seeders\TimetableSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GozaFeeCalculatorServiceTest extends TestCase
{
    use RefreshDatabase;

    private GozaFeeCalculatorService $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UserSeeder::class);
        $this->seed(StaffSeeder::class);
        $this->seed(TimetableSeeder::class);
        $this->seed(LocationTypeSeeder::class);
        $this->seed(LocationSeeder::class);
        $this->seed(EquipmentSeeder::class);
        $this->seed(GozaMasterSeeder::class);

        $this->calculator = app(GozaFeeCalculatorService::class);
    }

    public function test_general_single_and_fractional_and_mixed_categories(): void
    {
        $resSingle = $this->calculator->calculate(GozaMemberType::General, [
            ['booth_category' => GozaBoothCategory::General->value, 'booth_units' => 1.0],
        ]);
        $this->assertSame(1.0, $resSingle->totalBoothUnits);
        $this->assertSame(5000, $resSingle->boothFeeSubtotal);

        // 一般・0.5刻み（1.5区画）＋複数区分混在
        $resMixed = $this->calculator->calculate(GozaMemberType::General, [
            ['booth_category' => GozaBoothCategory::General->value, 'booth_units' => 1.5],
            ['booth_category' => GozaBoothCategory::FoodOnsiteCooking->value, 'booth_units' => 1.0],
        ]);
        $this->assertSame(2.5, $resMixed->totalBoothUnits);
        $this->assertSame(7500 + 12000, $resMixed->boothFeeSubtotal);
        $this->assertSame(19500, $resMixed->totalFee);
    }

    public function test_member_first_unit_and_half_price_extra_rules_including_mixed_and_fractional(): void
    {
        // 加盟店 1.5区画（一般店A）: 1区画目 2,000円 + 0.5区画 * 2,500円 = 3,250円
        $resFractional = $this->calculator->calculate(GozaMemberType::Member, [
            ['booth_category' => GozaBoothCategory::General->value, 'booth_units' => 1.5],
        ]);
        $this->assertSame(3250, $resFractional->boothFeeSubtotal);

        // 加盟店 複数区分混在: general 1.0 (2,000円) + food_onsite_cooking 1.0 (半額6,000円) = 8,000円
        $resMixed = $this->calculator->calculate(GozaMemberType::Member, [
            ['booth_category' => GozaBoothCategory::General->value, 'booth_units' => 1.0],
            ['booth_category' => GozaBoothCategory::FoodOnsiteCooking->value, 'booth_units' => 1.0],
        ]);
        $this->assertSame(2.0, $resMixed->totalBoothUnits);
        $this->assertSame(8000, $resMixed->boothFeeSubtotal);

        // 加盟店 小数混在: general 0.5 (1,000円) + food_prepackaged 1.0 (0.5枠 2,000*0.5=1,000円 + 超過0.5 * 4,500=2,250円 = 3,250円)
        $resMixedFrac = $this->calculator->calculate(GozaMemberType::Member, [
            ['booth_category' => GozaBoothCategory::General->value, 'booth_units' => 0.5],
            ['booth_category' => GozaBoothCategory::FoodPrepackaged->value, 'booth_units' => 1.0],
        ]);
        $this->assertSame(4250, $resMixedFrac->boothFeeSubtotal);
    }

    public function test_rental_equipments_two_day_inclusive_pricing_adjustment_and_snapshot_immutability(): void
    {
        $tarp = GozaRentalItem::where('name', 'タープテント')->firstOrFail();
        $weightSet = GozaRentalItem::where('name', 'ウエイト（4個セット）')->firstOrFail();
        $weightSingle = GozaRentalItem::where('name', 'ウエイト（単品）')->firstOrFail();

        $res = $this->calculator->calculate(
            GozaMemberType::General,
            [['booth_category' => GozaBoothCategory::FoodOnsiteCooking->value, 'booth_units' => 1.0]],
            [
                ['goza_rental_item_id' => $tarp->id, 'requested_qty' => 1],
                ['goza_rental_item_id' => $weightSet->id, 'requested_qty' => 1],
                ['goza_rental_item_id' => $weightSingle->id, 'requested_qty' => 2],
            ],
            feeAdjustment: -1000
        );

        // 出店料 12,000 + タープ 5,000 + ウエイト4個セット 1,000 + ウエイト単品 250*2=500 - 調整 1,000 = 17,500
        $this->assertSame(12000, $res->boothFeeSubtotal);
        $this->assertSame(6500, $res->rentalFeeSubtotal);
        $this->assertSame(17500, $res->totalFee);
        $this->assertSame('セット', $res->equipments[1]['unit_label']);
        $this->assertSame(4, $res->equipments[1]['unit_pack_size']);
        $this->assertSame('個', $res->equipments[2]['unit_label']);
        $this->assertSame(1, $res->equipments[2]['unit_pack_size']);

        // 減額が請求額を上回っても 0円下限で保護されること
        $resZeroFloor = $this->calculator->calculate(
            GozaMemberType::General,
            [['booth_category' => GozaBoothCategory::General->value, 'booth_units' => 1.0]],
            [],
            feeAdjustment: -99999
        );
        $this->assertSame(0, $resZeroFloor->totalFee);

        // 申込へスナップショット保存した後、マスター料金を改定しても既存明細は不変であること
        $edition = FestivalEdition::firstOrFail();
        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $edition->id,
            'booth_fee_subtotal' => $res->boothFeeSubtotal,
            'rental_fee_subtotal' => $res->rentalFeeSubtotal,
            'total_fee' => $res->totalFee,
        ]);
        $line = $app->lines()->create($res->lines[0]);

        GozaFeeMaster::where('booth_category', GozaBoothCategory::FoodOnsiteCooking->value)
            ->update(['general_unit_fee' => 18000]);

        $this->assertSame(12000, $line->fresh()->unit_fee);
        $this->assertSame(12000, $line->fresh()->subtotal_fee);
    }

    public function test_bundled_rental_item_is_free_up_to_parent_qty_and_charged_for_standalone_or_excess(): void
    {
        $tarp = GozaRentalItem::where('name', 'タープテント')->firstOrFail();
        $screen = GozaRentalItem::where('name', 'タープテント用三方幕')->firstOrFail();

        $this->assertSame($screen->id, $tarp->bundled_rental_item_id);

        // 1. テント1 + 三方幕1（セット包含0円）
        $resBundled = $this->calculator->calculate(
            GozaMemberType::General,
            [['booth_category' => GozaBoothCategory::FoodOnsiteCooking->value, 'booth_units' => 1.0]],
            [
                ['goza_rental_item_id' => $tarp->id, 'requested_qty' => 1],
                ['goza_rental_item_id' => $screen->id, 'requested_qty' => 1],
            ]
        );
        $this->assertSame(5000, $resBundled->rentalFeeSubtotal);
        $this->assertSame(1, $resBundled->equipments[1]['requested_qty']);
        $this->assertSame(1, $resBundled->equipments[1]['bundled_qty']);
        $this->assertSame(0, $resBundled->equipments[1]['subtotal_fee']);

        // 2. テント0 + 三方幕1（自前テントで三方幕のみ単独貸出 → 1,000円課金）
        $resStandalone = $this->calculator->calculate(
            GozaMemberType::General,
            [['booth_category' => GozaBoothCategory::FoodOnsiteCooking->value, 'booth_units' => 1.0]],
            [
                ['goza_rental_item_id' => $screen->id, 'requested_qty' => 1],
            ]
        );
        $this->assertSame(1000, $resStandalone->rentalFeeSubtotal);
        $this->assertSame(0, $resStandalone->equipments[0]['bundled_qty']);
        $this->assertSame(1000, $resStandalone->equipments[0]['subtotal_fee']);

        // 3. テント1 + 三方幕2（1枚セット込0円 + 超過1枚1,000円）
        $resExcess = $this->calculator->calculate(
            GozaMemberType::General,
            [['booth_category' => GozaBoothCategory::FoodOnsiteCooking->value, 'booth_units' => 1.0]],
            [
                ['goza_rental_item_id' => $tarp->id, 'requested_qty' => 1],
                ['goza_rental_item_id' => $screen->id, 'requested_qty' => 2],
            ]
        );
        $this->assertSame(6000, $resExcess->rentalFeeSubtotal);
        $this->assertSame(2, $resExcess->equipments[1]['requested_qty']);
        $this->assertSame(1, $resExcess->equipments[1]['bundled_qty']);
        $this->assertSame(1000, $resExcess->equipments[1]['subtotal_fee']);

        // 4. テント1 + 三方幕0（例外でテントのみ貸出 → 三方幕明細なし、5,000円）
        $resTentOnly = $this->calculator->calculate(
            GozaMemberType::General,
            [['booth_category' => GozaBoothCategory::FoodOnsiteCooking->value, 'booth_units' => 1.0]],
            [
                ['goza_rental_item_id' => $tarp->id, 'requested_qty' => 1],
            ]
        );
        $this->assertSame(5000, $resTentOnly->rentalFeeSubtotal);
        $this->assertCount(1, $resTentOnly->equipments);
    }

    public function test_consumable_item_is_rejected_by_fee_calculator(): void
    {
        $bag45 = GozaRentalItem::where('name', '追加ゴミ袋（45L）')->firstOrFail();

        $this->expectException(ValidationException::class);
        $this->calculator->calculate(
            GozaMemberType::General,
            [['booth_category' => GozaBoothCategory::General->value, 'booth_units' => 1.0]],
            [['goza_rental_item_id' => $bag45->id, 'requested_qty' => 2]]
        );
    }
}
