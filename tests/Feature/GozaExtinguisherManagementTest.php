<?php

namespace Tests\Feature;

use App\Enums\BoothCategory;
use App\Enums\BoothType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\LayoutItemStatus;
use App\Enums\LayoutItemType;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GozaExtinguisherManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $viewer;

    protected Timetable $day1;

    protected Timetable $day2;

    protected LayoutMap $mapDay1;

    protected LayoutArea $area;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $this->day1 = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '本祭1日目',
            'target_date' => '2026-10-17',
        ]);
        $this->day2 = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '本祭2日目',
            'target_date' => '2026-10-18',
        ]);

        $this->mapDay1 = LayoutMap::create([
            'timetable_id' => $this->day1->id,
            'name' => '1日目配置図',
        ]);
        $this->area = LayoutArea::create([
            'name' => '商店街中央',
            'display_order' => 10,
            'is_active' => true,
        ]);
    }

    public function test_extinguisher_screen_renders_with_vite_script_and_no_rose_classes(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('timetables.goza.extinguishers.index', $this->day1));

        $response->assertStatus(200);
        $response->assertSee('消火器算定・配置チェック');
        $response->assertSee('10:00〜11:00の設営確認時に実行委員が対象ブースへ直接持参配布');
        $response->assertSee('extinguisherNotesModal');

        $content = $response->getContent();
        $this->assertStringNotContainsString('rose-', $content);
        $this->assertTrue(
            str_contains($content, 'goza-extinguishers.js') || str_contains($content, 'goza-extinguishers-'),
            'goza-extinguishers.js Vite asset must be rendered.'
        );
    }

    public function test_recalculate_pair_split_and_update_notes_workflow(): void
    {
        $v1 = Vendor::factory()->create(['name' => '鉄板焼き店']);
        $v2 = Vendor::factory()->create(['name' => '唐揚げ店']);
        $v3 = Vendor::factory()->create(['name' => 'クレープ店']);

        $b1 = LayoutItem::create([
            'layout_map_id' => $this->mapDay1->id,
            'layout_area_id' => $this->area->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A01',
            'vendor_id' => $v1->id,
            'status' => LayoutItemStatus::Confirmed,
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'fire_usage_type' => GozaFireUsageType::Fire->value,
        ]);
        $b2 = LayoutItem::create([
            'layout_map_id' => $this->mapDay1->id,
            'layout_area_id' => $this->area->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A02',
            'vendor_id' => $v2->id,
            'status' => LayoutItemStatus::Confirmed,
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'fire_usage_type' => GozaFireUsageType::Fire->value,
        ]);
        $b3 = LayoutItem::create([
            'layout_map_id' => $this->mapDay1->id,
            'layout_area_id' => $this->area->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A05',
            'vendor_id' => $v3->id,
            'status' => LayoutItemStatus::Confirmed,
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'fire_usage_type' => GozaFireUsageType::Fire->value,
        ]);

        // 閲覧専用ユーザーは再算定不可
        $this->actingAs($this->viewer)
            ->post(route('timetables.goza.extinguishers.recalculate', $this->day1))
            ->assertStatus(403);

        // 自動再算定: [A01,A02] 共用(EX-01) + [A05] 単独(EX-02)
        $this->actingAs($this->admin)
            ->post(route('timetables.goza.extinguishers.recalculate', $this->day1))
            ->assertRedirect(route('timetables.goza.extinguishers.index', $this->day1));

        $this->assertDatabaseHas('goza_extinguisher_allocations', [
            'timetable_id' => $this->day1->id,
            'extinguisher_code' => 'EX-01',
            'allocation_type' => 'shared_pair',
        ]);
        $this->assertDatabaseHas('goza_extinguisher_allocations', [
            'timetable_id' => $this->day1->id,
            'extinguisher_code' => 'EX-02',
            'allocation_type' => 'single',
        ]);

        $ex1 = $this->day1->gozaExtinguisherAllocations()->where('extinguisher_code', 'EX-01')->firstOrFail();

        // 備考編集
        $this->actingAs($this->admin)
            ->patch(route('timetables.goza.extinguishers.update', [$this->day1, $ex1]), [
                'notes' => '境界テント支柱下に配置',
            ])
            ->assertRedirect(route('timetables.goza.extinguishers.index', $this->day1));
        $this->assertSame('境界テント支柱下に配置', $ex1->fresh()->notes);

        // 分割
        $this->actingAs($this->admin)
            ->post(route('timetables.goza.extinguishers.split', [$this->day1, $ex1]))
            ->assertRedirect(route('timetables.goza.extinguishers.index', $this->day1));
        $this->assertSame(3, $this->day1->gozaExtinguisherAllocations()->count());

        // 手動ペア (A01 & A05)
        $this->actingAs($this->admin)
            ->post(route('timetables.goza.extinguishers.pair', $this->day1), [
                'first_item_id' => $b1->id,
                'second_item_id' => $b3->id,
                'notes' => '特殊対面ペア',
            ])
            ->assertRedirect(route('timetables.goza.extinguishers.index', $this->day1));
        $this->assertSame(2, $this->day1->gozaExtinguisherAllocations()->count());
        $this->assertSame($b1->fresh()->extinguisher_allocation_id, $b3->fresh()->extinguisher_allocation_id);
        $this->assertNotNull($b2->fresh()->extinguisher_allocation_id);
    }

    public function test_booth_can_link_goza_application_and_copy_to_day2_without_copying_extinguisher_fk(): void
    {
        $vendor = Vendor::factory()->create(['name' => '商店街かき氷店']);
        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $this->day1->festival_edition_id,
            'vendor_id' => $vendor->id,
            'application_code' => 'GZ-2026-099',
            'status' => GozaApplicationStatus::Approved->value,
            'total_booth_units' => 1.5,
            'fire_usage_type' => GozaFireUsageType::Fire->value,
            'is_own_storefront' => false,
            'has_in_store_handwash' => true,
        ]);

        // 1日目に申込連動ブースを登録
        $this->actingAs($this->admin)
            ->post(route('timetables.layouts.booths.store', $this->day1), [
                'item_type' => 'booth',
                'code' => 'C01',
                'layout_area_id' => $this->area->id,
                'status' => 'confirmed',
                'category' => BoothCategory::GozaOutdoorCooking->value,
                'booth_type' => BoothType::Tent->value,
                'goza_application_id' => $app->id,
                'has_in_store_handwash' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('layout_items', [
            'layout_map_id' => $this->mapDay1->id,
            'code' => 'C01',
            'goza_application_id' => $app->id,
            'vendor_id' => $vendor->id,
            'fire_usage_type' => GozaFireUsageType::Fire->value,
            'has_in_store_handwash' => 1,
        ]);

        // 1日目の消火器を算定してから、2日目へ配置複製
        $this->actingAs($this->admin)
            ->post(route('timetables.goza.extinguishers.recalculate', $this->day1))
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->post(route('timetables.layouts.copy-from', $this->day2), [
                'source_timetable_id' => $this->day1->id,
                'overwrite' => '1',
            ])
            ->assertRedirect(route('timetables.layouts.booths', $this->day2));

        $day2Map = LayoutMap::where('timetable_id', $this->day2->id)->firstOrFail();
        $this->assertDatabaseHas('layout_items', [
            'layout_map_id' => $day2Map->id,
            'code' => 'C01',
            'goza_application_id' => $app->id,
            'extinguisher_allocation_id' => null,
            'has_in_store_handwash' => 1,
        ]);
    }
}
