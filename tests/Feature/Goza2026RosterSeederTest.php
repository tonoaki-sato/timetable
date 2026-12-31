<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaItemRole;
use App\Models\BoothFacilityMaster;
use App\Models\BoothFacilityMasterEquipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaItem;
use App\Models\Vendor;
use App\Services\EquipmentRequirementAggregationService;
use App\Services\GozaSettlementService;
use Database\Seeders\AreaSeeder;
use Database\Seeders\BoothFacilityMasterSeeder;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\FestivalEditionSeeder;
use Database\Seeders\Goza2026RosterSeeder;
use Database\Seeders\GozaMasterSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Database\Seeders\SectionSeeder;
use Database\Seeders\StaffSeeder;
use Database\Seeders\TimetableSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Goza2026RosterSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedDependencies(): void
    {
        $this->seed([
            UserSeeder::class,
            StaffSeeder::class,
            SectionSeeder::class,
            FestivalEditionSeeder::class,
            TimetableSeeder::class,
            LocationTypeSeeder::class,
            LocationSeeder::class,
            EquipmentSeeder::class,
            GozaMasterSeeder::class,
            AreaSeeder::class,
            BoothFacilityMasterSeeder::class,
        ]);
    }

    public function test_seeds_full_2026_goza_roster_layout_and_settlement_totals(): void
    {
        $this->seedDependencies();
        $this->seed(Goza2026RosterSeeder::class);

        $edition2026 = FestivalEdition::where('year', 2026)->firstOrFail();
        $edition2027 = FestivalEdition::where('year', 2027)->firstOrFail();

        $this->assertSame(80, Vendor::count());
        $this->assertSame(
            60,
            GozaApplication::where('festival_edition_id', $edition2026->id)
                ->where('status', GozaApplicationStatus::Approved->value)
                ->count()
        );
        $this->assertSame(
            1,
            GozaApplication::where('festival_edition_id', $edition2026->id)
                ->where('status', GozaApplicationStatus::Cancelled->value)
                ->count()
        );
        $this->assertSame(0, GozaApplication::where('festival_edition_id', $edition2027->id)->count());

        $totalBoothUnits = (float) GozaApplication::where('festival_edition_id', $edition2026->id)
            ->where('status', GozaApplicationStatus::Approved->value)
            ->sum('total_booth_units');
        $this->assertEqualsWithDelta(78.5, $totalBoothUnits, 0.01);

        // ブース・設備マスターへ投入された2026年ござ市ブース設備の集計確認（タープ34張、三方幕15枚、ウエイト176個、机29台、椅子13脚）
        $gozaEquipmentSums = BoothFacilityMasterEquipment::query()
            ->join('booth_facility_masters', 'booth_facility_masters.id', '=', 'booth_facility_master_equipments.booth_facility_master_id')
            ->join('equipments', 'equipments.id', '=', 'booth_facility_master_equipments.equipment_id')
            ->where('booth_facility_masters.festival_edition_id', $edition2026->id)
            ->whereIn('booth_facility_masters.category', BoothFacilityCategory::gozaValues())
            ->selectRaw('equipments.code, SUM(booth_facility_master_equipments.quantity) as total_qty')
            ->groupBy('equipments.code')
            ->pluck('total_qty', 'code')
            ->map(static fn (mixed $v): int => (int) $v)
            ->all();

        $this->assertSame(34, $gozaEquipmentSums['goza_tarp_tent'] ?? 0);
        $this->assertSame(15, $gozaEquipmentSums['goza_screen'] ?? 0);
        $this->assertSame(176, $gozaEquipmentSums['goza_weight'] ?? 0);
        $this->assertSame(29, $gozaEquipmentSums['goza_table'] ?? 0);
        $this->assertSame(13, $gozaEquipmentSums['goza_chair'] ?? 0);

        // 年次機材必要数集計（BoothFacilityMasterEquipment 経由で合算されること）
        $reqAggregation = app(EquipmentRequirementAggregationService::class)->aggregateForEdition($edition2026);
        $reqByCode = collect(array_merge(
            $reqAggregation['committee_items'],
            $reqAggregation['rental_items'],
            $reqAggregation['personal_items'],
        ))->keyBy(static fn ($dto): string => (string) $dto->equipment->code);

        $this->assertSame(34, $reqByCode->get('goza_tarp_tent')?->boothPeakQuantity);
        $this->assertSame(15, $reqByCode->get('goza_screen')?->boothPeakQuantity);
        $this->assertSame(176, $reqByCode->get('goza_weight')?->boothPeakQuantity);
        $this->assertSame(18, $reqByCode->get('rental_water_tank')?->boothPeakQuantity);

        // 事後精算集計（契約783,750円 + つきぐい追加ゴミ袋3,000円 = 786,750円）
        $settlement = app(GozaSettlementService::class)->getSettlementData($edition2026);
        $summary = $settlement['summary'];
        $this->assertSame(60, $summary['approved_count']);
        $this->assertSame(783750, $summary['contract_total_fee']);
        $this->assertSame(783750, $summary['collected_total']);
        $this->assertSame(3000, $summary['item_sales_total']);
        $this->assertSame(786750, $summary['total_cash_revenue']);
        $this->assertSame(0, $summary['unpaid_attending_amount']);

        // 特例調整・重複解消・1.5区画・混在明細・キャンセル・追加ゴミ袋の検証
        $shiraiwa = GozaApplication::where('application_code', 'GZ-2026-0025')->firstOrFail();
        $this->assertSame(-20000, $shiraiwa->fee_adjustment);
        $this->assertSame(0, $shiraiwa->total_fee);

        $tsukigui = GozaApplication::where('application_code', 'GZ-2026-0030')->firstOrFail();
        $this->assertSame(-3000, $tsukigui->fee_adjustment);
        $this->assertSame(10000, $tsukigui->total_fee);
        $this->assertSame(1, $tsukigui->dayItemSales()->count());
        $this->assertSame(3000, (int) $tsukigui->dayItemSales()->sum('subtotal_amount'));

        $medicalBlue = GozaApplication::where('application_code', 'GZ-2026-0054')->firstOrFail();
        $this->assertSame('1.5', (string) $medicalBlue->total_booth_units);
        $this->assertSame(9250, $medicalBlue->total_fee);

        foreach (['GZ-2026-0003', 'GZ-2026-0022', 'GZ-2026-0052'] as $mixedCode) {
            $mixed = GozaApplication::with('lines')->where('application_code', $mixedCode)->firstOrFail();
            $this->assertCount(2, $mixed->lines);
            $this->assertSame(17000, $mixed->booth_fee_subtotal);
        }

        $cancelled = GozaApplication::with('vendor')->where('application_code', 'GZ-2026-0061')->firstOrFail();
        $this->assertSame(GozaApplicationStatus::Cancelled->value, $cancelled->status);
        $this->assertSame('キャンセル出店サンプル', $cancelled->vendor?->name);

        $harapeko = GozaApplication::where('application_code', 'GZ-2026-0043')->firstOrFail();
        $this->assertSame('prepackaged', $harapeko->hygieneProfile->food_hygiene_type);
        $this->assertFalse($harapeko->hygieneProfile->needs_three_side_screen);

        // 現場配置コマ割り（第34回開催回次単位で78コマ割当、他開催回次は0件）
        $edition2027 = FestivalEdition::where('year', 2027)->firstOrFail();

        $edition2026Assigned = Goza2026RosterSeeder::resolveSlotMastersByCode($edition2026);
        $edition2026Assigned->each(static fn (BoothFacilityMaster $m) => $m->load('equipments.equipment'));

        $this->assertCount(78, $edition2026Assigned);
        $this->assertSame('白岩建設', $edition2026Assigned->get('A16')?->name);
        $this->assertSame('内藤ふとん店', $edition2026Assigned->get('A18')?->name);
        $this->assertSame('Café　DolceVita', $edition2026Assigned->get('A11')?->name);
        $this->assertSame('かたびら・スペース・しばた', $edition2026Assigned->get('A19')?->name);
        $this->assertSame('かたびら・スペース・しばた', $edition2026Assigned->get('A20')?->name);
        $this->assertSame(4, $edition2026Assigned->get('A04')?->equipments->count());
        $this->assertSame(0, $edition2026Assigned->get('A05')?->equipments->count());
        $this->assertSame(0, $edition2026Assigned->get('A06')?->equipments->count());
        $this->assertSame(BoothFacilityCategory::GozaCookedFood, $edition2026Assigned->get('A04')?->category);
        $this->assertSame(BoothFacilityCategory::GozaCookedFood, $edition2026Assigned->get('A05')?->category);
        $this->assertSame(BoothFacilityCategory::GozaGeneralGoods, $edition2026Assigned->get('A06')?->category);
        $this->assertSame(BoothFacilityCategory::GozaCookedFood, $edition2026Assigned->get('A39')?->category);
        $this->assertSame(3, $edition2026Assigned->get('B18')?->equipments->count());
        $this->assertSame(0, $edition2026Assigned->get('B24')?->equipments->count());

        $this->assertSame(
            35,
            BoothFacilityMaster::where('festival_edition_id', $edition2026->id)
                ->whereIn('category', BoothFacilityCategory::gozaValues())
                ->where('booth_type', 'open_stall')
                ->count()
        );

        $this->assertSame(
            78,
            BoothFacilityMaster::where('festival_edition_id', $edition2026->id)
                ->whereIn('category', BoothFacilityCategory::gozaValues())
                ->count()
        );
        $this->assertSame(
            0,
            BoothFacilityMaster::where('festival_edition_id', $edition2027->id)
                ->whereIn('category', BoothFacilityCategory::gozaValues())
                ->count()
        );
        $this->assertSame(60, GozaDayCheckin::count());
    }

    public function test_seeder_is_idempotent_when_executed_twice(): void
    {
        $this->seedDependencies();
        $this->seed(Goza2026RosterSeeder::class);
        $this->seed(Goza2026RosterSeeder::class);

        $edition2026 = FestivalEdition::where('year', 2026)->firstOrFail();

        $this->assertSame(80, Vendor::count());
        $this->assertSame(61, GozaApplication::where('festival_edition_id', $edition2026->id)->count());
        $this->assertSame(60, GozaDayCheckin::count());
        $this->assertSame(
            78,
            BoothFacilityMaster::where('festival_edition_id', $edition2026->id)
                ->whereIn('category', BoothFacilityCategory::gozaValues())
                ->count()
        );

        $settlement = app(GozaSettlementService::class)->getSettlementData($edition2026);
        $this->assertSame(786750, $settlement['summary']['total_cash_revenue']);
    }

    public function test_migrates_existing_2027_web_csv_applications_without_duplication(): void
    {
        $this->seedDependencies();

        $edition2027 = FestivalEdition::where('year', 2027)->firstOrFail();
        $weightSingle = GozaItem::where('unit_pack_size', 1)
            ->where('item_role', GozaItemRole::Weight->value)
            ->firstOrFail();

        $kawamuraVendor = Vendor::create([
            'name' => '食と酒　川むら',
            'member_type' => 'member',
            'contact_person' => '出店担当者 13',
            'email' => 'goza-vendor-13@example.test',
            'contact_method' => 'email',
        ]);
        $kawamuraApp = GozaApplication::create([
            'festival_edition_id' => $edition2027->id,
            'vendor_id' => $kawamuraVendor->id,
            'application_code' => 'GZ-2027-0004',
            'source' => 'external_web',
            'external_csv_id' => '39',
            'member_type' => 'member',
            'total_booth_units' => 1.0,
            'booth_fee_subtotal' => 2000,
            'rental_fee_subtotal' => 1000,
            'total_fee' => 3000,
            'status' => GozaApplicationStatus::Received->value,
        ]);
        $kawamuraApp->hygieneProfile()->create([
            'food_hygiene_type' => 'onsite_cooking',
            'fire_usage_type' => 'fire',
        ]);
        $kawamuraApp->lines()->create([
            'booth_category' => GozaBoothCategory::FoodOnsiteCooking->value,
            'booth_units' => 1.0,
            'unit_fee' => 2000,
            'subtotal_fee' => 2000,
        ]);
        $kawamuraApp->equipments()->create([
            'goza_item_id' => $weightSingle->id,
            'requested_qty' => 4,
            'unit_price' => 250,
            'unit_pack_size' => 1,
            'unit_label' => '個',
            'subtotal_fee' => 1000,
        ]);

        $takahashiVendor = Vendor::create([
            'name' => 'キャンセル出店サンプル',
            'member_type' => 'general',
            'contact_person' => '出店担当者 61',
            'contact' => '090-0000-0061',
            'email' => 'goza-vendor-61@example.test',
            'contact_method' => 'email',
        ]);
        $takahashiApp = GozaApplication::create([
            'festival_edition_id' => $edition2027->id,
            'vendor_id' => $takahashiVendor->id,
            'application_code' => 'GZ-2027-0013',
            'source' => 'external_web',
            'external_csv_id' => '30',
            'member_type' => 'general',
            'total_booth_units' => 1.0,
            'booth_fee_subtotal' => 12000,
            'rental_fee_subtotal' => 0,
            'total_fee' => 12000,
            'status' => GozaApplicationStatus::Received->value,
        ]);
        $takahashiApp->hygieneProfile()->create([
            'food_hygiene_type' => 'onsite_cooking',
            'fire_usage_type' => 'fire',
        ]);

        $this->seed(Goza2026RosterSeeder::class);

        $edition2026 = FestivalEdition::where('year', 2026)->firstOrFail();

        $this->assertSame(80, Vendor::count());
        $this->assertSame(0, GozaApplication::where('festival_edition_id', $edition2027->id)->count());

        $migratedKawamura = GozaApplication::with('equipments.rentalItem')->findOrFail($kawamuraApp->id);
        $this->assertSame($edition2026->id, $migratedKawamura->festival_edition_id);
        $this->assertSame('GZ-2026-0013', $migratedKawamura->application_code);
        $this->assertSame(GozaApplicationStatus::Approved->value, $migratedKawamura->status);
        $this->assertSame(10000, $migratedKawamura->total_fee);
        $weightEquip = $migratedKawamura->equipments->first(
            static fn ($e): bool => $e->rentalItem?->unit_pack_size === 4
        );
        $this->assertNotNull($weightEquip);
        $this->assertSame(1, $weightEquip->requested_qty);

        $migratedTakahashi = GozaApplication::where('external_csv_id', '30')->firstOrFail();
        $this->assertSame($edition2026->id, $migratedTakahashi->festival_edition_id);
        $this->assertSame('GZ-2026-0061', $migratedTakahashi->application_code);
        $this->assertSame(GozaApplicationStatus::Cancelled->value, $migratedTakahashi->status);
    }
}
