<?php

namespace Tests\Feature;

use App\Enums\Goza\GozaRentalItemRole;
use App\Models\GozaFeeMaster;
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
        $response->assertSee('1個 = 実数 1');
        $response->assertSee('ウエイト（4個セット）');
        $response->assertSee('1,000');
        $response->assertSee('1セット = 実数 4');
        $response->assertSee('id="modal-fee-master-form"', false);
        $response->assertSee('id="modal-rental-item-form"', false);
        $response->assertSee('id="rental_item_role"', false);
        $response->assertSee('貸出品・当日販売品単価マスター');
        $response->assertSee('追加ゴミ袋（45L）');
        $response->assertSee('追加ゴミ袋（70L）');
        $response->assertSee('当日販売');
        $response->assertDontSee('id="modal-pricing-setting-form"', false);
        $response->assertDontSee('追加ゴミ袋等 随時改定単価設定');

        // 基本セット付属貸出品の選択肢に consumable 品目が含まれないこと
        $bag45 = GozaRentalItem::where('name', '追加ゴミ袋（45L）')->firstOrFail();
        preg_match('/<select id="rental_bundled_rental_item_id".*?<\/select>/s', (string) $response->getContent(), $selMatches);
        $this->assertNotEmpty($selMatches);
        $this->assertStringNotContainsString('value="'.$bag45->id.'"', $selMatches[0]);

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
        // 1. 独立貸出備品マスターとして任意の品目役割（item_role）付きで貸出品へ登録可能であること
        $this->actingAs($this->admin)->post(route('goza.pricing.rentals.store'), [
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

        // 2. 別単位（例: 2個セット）を追加登録・更新・削除できること
        $this->actingAs($this->admin)->post(route('goza.pricing.rentals.store'), [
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

        $bag45 = GozaRentalItem::where('name', '追加ゴミ袋（45L）')->firstOrFail();
        $this->actingAs($this->admin)->put(route('goza.pricing.rentals.update', $bag45), [
            'item_role' => GozaRentalItemRole::Consumable->value,
            'name' => '追加ゴミ袋（45L）',
            'unit_price' => 120,
            'unit_pack_size' => 1,
            'unit_label' => '枚',
            'is_active' => '1',
        ])->assertRedirect(route('goza.pricing.index'));

        $this->assertDatabaseHas('goza_rental_items', [
            'id' => $bag45->id,
            'item_role' => GozaRentalItemRole::Consumable->value,
            'unit_price' => 120,
        ]);

        // 旧 goza/pricing/settings ルートは 404 となること
        $this->actingAs($this->admin)->put('/goza/pricing/settings/1', [
            'label' => '旧設定',
            'amount' => 120,
        ])->assertStatus(404);

        // 4. タープテントとタープテント用三方幕の基本セット紐づけ確認と自己参照・consumable指定拒否
        $tarp = GozaRentalItem::where('name', 'タープテント')->firstOrFail();
        $screen = GozaRentalItem::where('name', 'タープテント用三方幕')->firstOrFail();
        $this->assertSame($screen->id, $tarp->bundled_rental_item_id);

        $this->actingAs($this->admin)->put(route('goza.pricing.rentals.update', $tarp), [
            'item_role' => $tarp->item_role,
            'bundled_rental_item_id' => $tarp->id,
            'name' => $tarp->name,
            'unit_price' => $tarp->unit_price,
            'unit_pack_size' => $tarp->unit_pack_size,
            'unit_label' => $tarp->unit_label,
            'is_active' => '1',
        ])->assertSessionHasErrors('bundled_rental_item_id');

        $this->actingAs($this->admin)->put(route('goza.pricing.rentals.update', $tarp), [
            'item_role' => $tarp->item_role,
            'bundled_rental_item_id' => $bag45->id,
            'name' => $tarp->name,
            'unit_price' => $tarp->unit_price,
            'unit_pack_size' => $tarp->unit_pack_size,
            'unit_label' => $tarp->unit_label,
            'is_active' => '1',
        ])->assertSessionHasErrors('bundled_rental_item_id');
    }
}
