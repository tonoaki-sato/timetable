<?php

namespace Tests\Feature;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaExtinguisherAllocation;
use App\Models\GozaRentalItem;
use App\Models\LayoutItem;
use App\Models\Timetable;
use App\Models\Vendor;
use App\Services\GozaEquipmentAggregationService;
use App\Services\GozaPlacementValidationService;
use App\Services\GozaSettlementService;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\FestivalEditionSeeder;
use Database\Seeders\Goza2026RosterSeeder;
use Database\Seeders\GozaMasterSeeder;
use Database\Seeders\LaneSeeder;
use Database\Seeders\LayoutAreaSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Database\Seeders\SiteLayoutSeeder;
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
            LaneSeeder::class,
            FestivalEditionSeeder::class,
            TimetableSeeder::class,
            LocationTypeSeeder::class,
            LocationSeeder::class,
            EquipmentSeeder::class,
            GozaMasterSeeder::class,
            LayoutAreaSeeder::class,
            SiteLayoutSeeder::class,
        ]);
    }

    public function test_seeds_full_2026_goza_roster_layout_and_settlement_totals(): void
    {
        $this->seedDependencies();
        $this->seed(Goza2026RosterSeeder::class);

        $edition2026 = FestivalEdition::where('year', 2026)->firstOrFail();
        $edition2027 = FestivalEdition::where('year', 2027)->firstOrFail();

        $this->assertSame(61, Vendor::count());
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

        // 貸出備品集計（タープ34張、現地調理セット三方幕15枚[在庫15と一致/0円]、ウエイト44セット=176個、机29台、椅子13脚）
        $aggregation = app(GozaEquipmentAggregationService::class)->aggregateForEdition($edition2026);
        $byCode = collect(array_merge($aggregation['committee_items'], $aggregation['rental_items']))
            ->keyBy(static fn (array $item): string => (string) $item['equipment']->code);

        $this->assertSame(34, $byCode['goza_tarp_tent']['total_requested_qty']);
        $this->assertSame(15, $byCode['goza_screen']['total_requested_qty']);
        $this->assertSame(15, $byCode['goza_screen']['total_physical_qty']);
        $this->assertSame(0, $byCode['goza_screen']['shortage_qty']);
        $this->assertSame(0, $byCode['goza_screen']['total_fee']);
        $this->assertSame(44, $byCode['goza_weight']['total_requested_qty']);
        $this->assertSame(176, $byCode['goza_weight']['total_physical_qty']);
        $this->assertSame(29, $byCode['goza_table']['total_requested_qty']);
        $this->assertSame(13, $byCode['goza_chair']['total_requested_qty']);

        // 事後精算集計（契約783,750円 + つきぐい追加ゴミ袋3,000円 = 786,750円）
        $settlement = app(GozaSettlementService::class)->getSettlementData($edition2026);
        $summary = $settlement['summary'];
        $this->assertSame(60, $summary['approved_count']);
        $this->assertSame(783750, $summary['contract_total_fee']);
        $this->assertSame(783750, $summary['collected_total']);
        $this->assertSame(3000, $summary['extra_bag_sales_total']);
        $this->assertSame(786750, $summary['total_cash_revenue']);
        $this->assertSame(0, $summary['unpaid_attending_amount']);

        // 特例調整・重複解消・1.5区画・混在明細・キャンセル・追加ゴミ袋の検証
        $shiraiwa = GozaApplication::where('application_code', 'GZ-2026-0025')->firstOrFail();
        $this->assertSame(-20000, $shiraiwa->fee_adjustment);
        $this->assertSame(0, $shiraiwa->total_fee);

        $tsukigui = GozaApplication::where('application_code', 'GZ-2026-0030')->firstOrFail();
        $this->assertSame(-3000, $tsukigui->fee_adjustment);
        $this->assertSame(10000, $tsukigui->total_fee);
        $this->assertSame(3000, (int) $tsukigui->dayCheckins()->sum('extra_bag_sales_amount'));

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
        $this->assertSame('高橋克明', $cancelled->vendor?->name);

        $harapeko = GozaApplication::where('application_code', 'GZ-2026-0043')->firstOrFail();
        $this->assertSame('prepackaged', $harapeko->food_hygiene_type);
        $this->assertFalse($harapeko->needs_three_side_screen);

        // 現場配置コマ割り（2026-10-11, 2026-10-12 のみ各78コマ＝156件割当、他日程は0件）
        $timetables = Timetable::all();
        $day1 = $timetables->first(static fn (Timetable $t): bool => $t->target_date?->format('Y-m-d') === '2026-10-11');
        $day2 = $timetables->first(static fn (Timetable $t): bool => $t->target_date?->format('Y-m-d') === '2026-10-12');
        $this->assertNotNull($day1);
        $this->assertNotNull($day2);

        $this->assertSame($edition2026->id, $day1->festival_edition_id);
        $this->assertSame($edition2026->id, $day2->festival_edition_id);

        $day1Assigned = LayoutItem::whereHas('layoutMap', static fn ($q) => $q->where('timetable_id', $day1->id))
            ->whereNotNull('goza_application_id')
            ->get()
            ->keyBy('code');
        $day2Assigned = LayoutItem::whereHas('layoutMap', static fn ($q) => $q->where('timetable_id', $day2->id))
            ->whereNotNull('goza_application_id')
            ->get();

        $this->assertCount(78, $day1Assigned);
        $this->assertCount(78, $day2Assigned);
        $this->assertSame('白岩建設', $day1Assigned->get('A16')?->name);
        $this->assertSame('内藤ふとん店', $day1Assigned->get('A18')?->name);
        $this->assertSame('Café　DolceVita', $day1Assigned->get('A11')?->name);
        $this->assertSame('かたびら・スペース・しばた', $day1Assigned->get('A19')?->name);
        $this->assertSame('かたびら・スペース・しばた', $day1Assigned->get('A20')?->name);
        $this->assertSame('1.5', (string) $day1Assigned->get('A01')?->booth_units);

        $otherTimetableIds = $timetables
            ->reject(static fn (Timetable $t): bool => in_array($t->id, [$day1->id, $day2->id], true))
            ->pluck('id')
            ->all();
        $this->assertSame(
            0,
            LayoutItem::whereHas('layoutMap', static fn ($q) => $q->whereIn('timetable_id', $otherTimetableIds))
                ->whereNotNull('goza_application_id')
                ->count()
        );
        $this->assertSame(120, GozaDayCheckin::count());

        $validationService = app(GozaPlacementValidationService::class);
        $this->assertSame(0, $validationService->validateForTimetable($day1)['summary']['screen_warning_count']);
        $this->assertSame(0, $validationService->validateForTimetable($day2)['summary']['screen_warning_count']);

        // 消火器配置計画（1日目17件＋2日目17件＝計34件・対象56区画）
        $this->assertSame(34, GozaExtinguisherAllocation::count());
        $this->assertSame(17, GozaExtinguisherAllocation::where('timetable_id', $day1->id)->count());
        $this->assertSame(17, GozaExtinguisherAllocation::where('timetable_id', $day2->id)->count());
        $this->assertSame(56, LayoutItem::whereNotNull('extinguisher_allocation_id')->count());

        $day1Ex09 = GozaExtinguisherAllocation::with('layoutItems')
            ->where('timetable_id', $day1->id)
            ->where('extinguisher_code', 'EX-09')
            ->firstOrFail();
        $this->assertSame('single', $day1Ex09->allocation_type);
        $this->assertSame(['A45'], $day1Ex09->layoutItems->pluck('code')->all());

        $day2Ex09 = GozaExtinguisherAllocation::with('layoutItems')
            ->where('timetable_id', $day2->id)
            ->where('extinguisher_code', 'EX-09')
            ->firstOrFail();
        $this->assertSame('shared_pair', $day2Ex09->allocation_type);
        $this->assertSame(['A45', 'A46'], $day2Ex09->layoutItems->pluck('code')->all());
    }

    public function test_seeder_is_idempotent_when_executed_twice(): void
    {
        $this->seedDependencies();
        $this->seed(Goza2026RosterSeeder::class);
        $this->seed(Goza2026RosterSeeder::class);

        $edition2026 = FestivalEdition::where('year', 2026)->firstOrFail();

        $this->assertSame(61, Vendor::count());
        $this->assertSame(61, GozaApplication::where('festival_edition_id', $edition2026->id)->count());
        $this->assertSame(120, GozaDayCheckin::count());
        $this->assertSame(156, LayoutItem::whereNotNull('goza_application_id')->count());
        $this->assertSame(34, GozaExtinguisherAllocation::count());
        $this->assertSame(56, LayoutItem::whereNotNull('extinguisher_allocation_id')->count());

        $settlement = app(GozaSettlementService::class)->getSettlementData($edition2026);
        $this->assertSame(786750, $settlement['summary']['total_cash_revenue']);
    }

    public function test_migrates_existing_2027_web_csv_applications_without_duplication(): void
    {
        $this->seedDependencies();

        $edition2027 = FestivalEdition::where('year', 2027)->firstOrFail();
        $weightSingle = GozaRentalItem::where('unit_pack_size', 1)
            ->whereHas('equipment', static fn ($q) => $q->where('code', 'goza_weight'))
            ->firstOrFail();

        $kawamuraVendor = Vendor::create([
            'name' => '食と酒　川むら',
            'member_type' => 'member',
            'contact_person' => '川村　喜與志',
            'email' => 'kiyokawamura0407@gmail.com',
            'contact_method' => 'email',
        ]);
        $kawamuraApp = GozaApplication::create([
            'festival_edition_id' => $edition2027->id,
            'vendor_id' => $kawamuraVendor->id,
            'application_code' => 'GZ-2027-0004',
            'source' => 'external_web',
            'external_csv_id' => '39',
            'member_type' => 'member',
            'food_hygiene_type' => 'onsite_cooking',
            'fire_usage_type' => 'fire',
            'total_booth_units' => 1.0,
            'booth_fee_subtotal' => 2000,
            'rental_fee_subtotal' => 1000,
            'total_fee' => 3000,
            'status' => GozaApplicationStatus::Received->value,
        ]);
        $kawamuraApp->lines()->create([
            'booth_category' => GozaBoothCategory::FoodOnsiteCooking->value,
            'booth_units' => 1.0,
            'unit_fee' => 2000,
            'subtotal_fee' => 2000,
        ]);
        $kawamuraApp->equipments()->create([
            'goza_rental_item_id' => $weightSingle->id,
            'requested_qty' => 4,
            'unit_price' => 250,
            'unit_pack_size' => 1,
            'unit_label' => '個',
            'subtotal_fee' => 1000,
        ]);

        $takahashiVendor = Vendor::create([
            'name' => '高橋克明',
            'member_type' => 'general',
            'contact_person' => '高橋克明',
            'contact' => '09023121142',
            'email' => 'takahashishokai100yr@gmail.com',
            'contact_method' => 'email',
        ]);
        GozaApplication::create([
            'festival_edition_id' => $edition2027->id,
            'vendor_id' => $takahashiVendor->id,
            'application_code' => 'GZ-2027-0013',
            'source' => 'external_web',
            'external_csv_id' => '30',
            'member_type' => 'general',
            'food_hygiene_type' => 'onsite_cooking',
            'fire_usage_type' => 'fire',
            'total_booth_units' => 1.0,
            'booth_fee_subtotal' => 12000,
            'rental_fee_subtotal' => 0,
            'total_fee' => 12000,
            'status' => GozaApplicationStatus::Received->value,
        ]);

        $this->seed(Goza2026RosterSeeder::class);

        $edition2026 = FestivalEdition::where('year', 2026)->firstOrFail();

        $this->assertSame(61, Vendor::count());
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
