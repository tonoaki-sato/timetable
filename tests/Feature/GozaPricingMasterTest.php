<?php

namespace Tests\Feature;

use App\Enums\Goza\GozaRentalItemRole;
use App\Models\Equipment;
use App\Models\GozaFeeMaster;
use App\Models\GozaPricingSetting;
use App\Models\GozaRentalItem;
use App\Models\User;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\GozaMasterSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Database\Seeders\StaffSeeder;
use Database\Seeders\TimetableSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GozaPricingMasterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $viewer;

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

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
    }

    public function test_index_renders_pricing_masters_with_flexible_weight_unit_and_item_role_select(): void
    {
        $response = $this->actingAs($this->admin)->get(route('goza.pricing.index'));
        $response->assertStatus(200);
        $response->assertSee('料金・貸出単価設定（随時改定）');
        $response->assertSee('タープテント用三方幕');
        $response->assertSee('ウエイト（単品）');
        $response->assertSee('250');
        $response->assertSee('1個 = 実数 1個');
        $response->assertSee('ウエイト（4個セット）');
        $response->assertSee('1,000');
        $response->assertSee('1セット = 実数 4個');
        $response->assertSee('id="modal-fee-master-form"', false);
        $response->assertSee('id="modal-rental-item-form"', false);
        $response->assertSee('id="rental_item_role"', false);
        $response->assertSee('id="modal-pricing-setting-form"', false);

        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/goza-pricing(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
    }

    public function test_role_authorization_for_pricing_master(): void
    {
        $fee = GozaFeeMaster::firstOrFail();

        $this->actingAs($this->viewer)->get(route('goza.pricing.index'))->assertStatus(403);
        $this->actingAs($this->operator)->get(route('goza.pricing.index'))->assertStatus(200);

        $this->actingAs($this->operator)->put(route('goza.pricing.fees.update', $fee), [
            'display_label' => '変更試行',
            'member_first_unit_fee' => 2000,
            'member_extra_unit_fee' => 3000,
            'general_unit_fee' => 6000,
        ])->assertStatus(403);
    }

    public function test_admin_can_revise_fees_settings_and_manage_goza_rental_items_with_item_role(): void
    {
        // 1. ガード廃止に伴い、任意の機材を品目役割（item_role）付きで貸出品へ登録可能であること
        $pipeTent = Equipment::where('code', 'pipe_tent_15x2')->firstOrFail();
        $this->actingAs($this->admin)->post(route('goza.pricing.rentals.store'), [
            'equipment_id' => $pipeTent->id,
            'item_role' => GozaRentalItemRole::Other->value,
            'name' => '特別テント貸出（運用許可分）',
            'unit_price' => 8000,
            'unit_pack_size' => 1,
            'unit_label' => '張',
            'is_active' => '1',
        ])->assertRedirect(route('goza.pricing.index'));

        $specialTent = GozaRentalItem::where('name', '特別テント貸出（運用許可分）')->firstOrFail();
        $this->assertSame(GozaRentalItemRole::Other->value, $specialTent->item_role);
        $this->actingAs($this->admin)->delete(route('goza.pricing.rentals.destroy', $specialTent))
            ->assertRedirect(route('goza.pricing.index'));

        // 2. 同一ウエイト資機材へ1:Nで別単位（例: 2個セット）を追加登録・更新・削除できること
        $gozaWeight = Equipment::where('code', 'goza_weight')->firstOrFail();
        $this->actingAs($this->admin)->post(route('goza.pricing.rentals.store'), [
            'equipment_id' => $gozaWeight->id,
            'item_role' => GozaRentalItemRole::Weight->value,
            'name' => 'ウエイト（2個セット）',
            'unit_price' => 500,
            'unit_pack_size' => 2,
            'unit_label' => '組',
            'description' => '1組=ウエイト2個消費',
            'is_active' => '1',
            'revised_at' => '2026-11-28',
            'revision_note' => 'ハーフセット追加',
        ])->assertRedirect(route('goza.pricing.index'));

        $added = GozaRentalItem::where('name', 'ウエイト（2個セット）')->firstOrFail();
        $this->assertSame(2, $added->unit_pack_size);
        $this->assertSame('組', $added->unit_label);
        $this->assertSame(GozaRentalItemRole::Weight->value, $added->item_role);

        $this->actingAs($this->admin)->put(route('goza.pricing.rentals.update', $added), [
            'equipment_id' => $gozaWeight->id,
            'item_role' => GozaRentalItemRole::Weight->value,
            'name' => 'ウエイト（2個セット改定）',
            'unit_price' => 600,
            'unit_pack_size' => 2,
            'unit_label' => '半セット',
            'is_active' => '1',
        ])->assertRedirect(route('goza.pricing.index'));

        $this->assertDatabaseHas('goza_rental_items', [
            'id' => $added->id,
            'unit_price' => 600,
            'unit_label' => '半セット',
            'item_role' => GozaRentalItemRole::Weight->value,
        ]);

        $this->actingAs($this->admin)->delete(route('goza.pricing.rentals.destroy', $added))
            ->assertRedirect(route('goza.pricing.index'));
        $this->assertDatabaseMissing('goza_rental_items', ['id' => $added->id]);

        // 3. 出店料改定・ゴミ袋単価改定
        $fee = GozaFeeMaster::where('booth_category', 'general')->firstOrFail();
        $this->actingAs($this->admin)->put(route('goza.pricing.fees.update', $fee), [
            'display_label' => '一般（物販・展示）改定版',
            'member_first_unit_fee' => 2200,
            'member_extra_unit_fee' => 2750,
            'general_unit_fee' => 5500,
            'revised_at' => '2027-04-01',
            'revision_note' => '物価改定',
        ])->assertRedirect(route('goza.pricing.index'));

        $this->assertDatabaseHas('goza_fee_masters', [
            'id' => $fee->id,
            'general_unit_fee' => 5500,
            'revision_note' => '物価改定',
        ]);

        $bagSetting = GozaPricingSetting::where('setting_key', 'garbage_bag_45l_price')->firstOrFail();
        $this->actingAs($this->admin)->put(route('goza.pricing.settings.update', $bagSetting), [
            'label' => '追加ゴミ袋（45L）',
            'amount' => 120,
            'revised_at' => '2027-04-01',
            'revision_note' => '資材高騰改定',
        ])->assertRedirect(route('goza.pricing.index'));

        $this->assertDatabaseHas('goza_pricing_settings', [
            'id' => $bagSetting->id,
            'amount' => 120,
        ]);

        // 4. タープテントとタープテント用三方幕の基本セット紐づけ確認と自己参照拒否
        $tarp = GozaRentalItem::where('name', 'タープテント')->firstOrFail();
        $screen = GozaRentalItem::where('name', 'タープテント用三方幕')->firstOrFail();
        $this->assertSame($screen->id, $tarp->bundled_rental_item_id);

        $this->actingAs($this->admin)->put(route('goza.pricing.rentals.update', $tarp), [
            'equipment_id' => $tarp->equipment_id,
            'item_role' => $tarp->item_role,
            'bundled_rental_item_id' => $tarp->id,
            'name' => $tarp->name,
            'unit_price' => $tarp->unit_price,
            'unit_pack_size' => $tarp->unit_pack_size,
            'unit_label' => $tarp->unit_label,
            'is_active' => '1',
        ])->assertSessionHasErrors('bundled_rental_item_id');
    }
}
