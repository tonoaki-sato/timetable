<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AreaMasterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
    }

    public function test_index_renders_assets_and_modal_doms(): void
    {
        Area::factory()->create(['name' => 'A通りテストエリア', 'display_order' => 10]);

        $response = $this->actingAs($this->admin)->get(route('areas.index'));

        $response->assertOk()
            ->assertSee('エリアマスター')
            ->assertSee('A通りテストエリア')
            ->assertSee('id="btn-open-create-area"', false)
            ->assertSee('id="modal-area-form"', false)
            ->assertSee('id="modal-area-detail"', false)
            ->assertSee('areas-', false);
    }

    public function test_admin_can_crud_and_reorder_areas_with_usage_delete_guard(): void
    {
        $location = Location::factory()->create(['name' => '長島駐車場']);

        // 登録
        $this->actingAs($this->admin)->post(route('areas.store'), [
            'name' => '長島駐車場内',
            'location_id' => $location->id,
            'notes' => '電源あり',
            'is_active' => '1',
        ])->assertRedirect(route('areas.index'));

        $area1 = Area::where('name', '長島駐車場内')->firstOrFail();
        $area2 = Area::factory()->create(['name' => 'メイン通りB列', 'display_order' => 20]);

        // 更新
        $this->actingAs($this->operator)->put(route('areas.update', $area1), [
            'name' => '長島駐車場（キッチンカー）',
            'location_id' => $location->id,
            'is_active' => '1',
        ])->assertRedirect(route('areas.index'));

        $this->assertDatabaseHas('areas', [
            'id' => $area1->id,
            'name' => '長島駐車場（キッチンカー）',
        ]);

        // 並び替え
        $this->actingAs($this->admin)->postJson(route('areas.reorder'), [
            'area_ids' => [$area2->id, $area1->id],
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertSame(10, $area2->fresh()->display_order);
        $this->assertSame(20, $area1->fresh()->display_order);

        // 使用中は削除不可
        $edition = FestivalEdition::factory()->create();
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area1->id,
            'name' => 'テスト企業ブース',
            'category' => BoothFacilityCategory::CorporateBooth,
        ]);

        $this->actingAs($this->admin)->deleteJson(route('areas.destroy', $area1))
            ->assertStatus(422);
        $this->assertDatabaseHas('areas', ['id' => $area1->id]);

        // 未使用は削除可能
        $this->actingAs($this->admin)->delete(route('areas.destroy', $area2))
            ->assertRedirect(route('areas.index'));
        $this->assertDatabaseMissing('areas', ['id' => $area2->id]);
    }

    public function test_viewer_cannot_mutate_areas(): void
    {
        $area = Area::factory()->create();

        $this->actingAs($this->viewer)->get(route('areas.index'))->assertOk();
        $this->actingAs($this->viewer)->postJson(route('areas.store'), ['name' => '権限外'])->assertForbidden();
        $this->actingAs($this->viewer)->putJson(route('areas.update', $area), ['name' => '権限外'])->assertForbidden();
        $this->actingAs($this->viewer)->deleteJson(route('areas.destroy', $area))->assertForbidden();
        $this->actingAs($this->viewer)->postJson(route('areas.reorder'), ['area_ids' => [$area->id]])->assertForbidden();
    }
}
