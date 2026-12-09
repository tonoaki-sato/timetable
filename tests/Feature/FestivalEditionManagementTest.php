<?php

namespace Tests\Feature;

use App\Enums\Goza\FestivalEditionStatus;
use App\Models\FestivalEdition;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FestivalEditionManagementTest extends TestCase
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

    public function test_index_renders_editions_with_timetables_modals_and_vite_js(): void
    {
        $edition = FestivalEdition::factory()->create([
            'year' => 2026,
            'edition_number' => 34,
            'name' => '第34回 保土ケ谷宿場まつり（2026）',
            'status' => FestivalEditionStatus::Completed->value,
        ]);

        Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'target_date' => '2026-10-11',
            'name' => '宿場まつり 1日目',
        ]);

        $response = $this->actingAs($this->admin)->get(route('festival-editions.index'));
        $response->assertStatus(200);
        $response->assertSee('開催回次管理');
        $response->assertSee('第34回 保土ケ谷宿場まつり（2026）');
        $response->assertSeeInOrder([
            '開催年 / 回次',
            '開催回名称',
            'ステータス',
            '日程',
            '操作',
        ]);
        $response->assertDontSee('申込件数');
        $response->assertDontSee('<th scope="col" class="px-4 py-2.5 whitespace-nowrap">紐づく運行日程</th>', false);
        $response->assertSee('id="modal-edition-detail"', false);
        $response->assertSee('id="modal-edition-form"', false);
        $response->assertSee('id="btn-open-create-edition"', false);

        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/festival-editions(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
    }

    public function test_admin_can_crud_festival_editions_while_operator_and_viewer_are_read_only(): void
    {
        $payload = [
            'year' => 2028,
            'edition_number' => 36,
            'name' => '第36回 保土ケ谷宿場まつり（2028）',
            'status' => FestivalEditionStatus::Planning->value,
            'notes' => 'テスト開催回',
        ];

        $this->actingAs($this->operator)->get(route('festival-editions.index'))->assertStatus(200);
        $this->actingAs($this->viewer)->get(route('festival-editions.index'))->assertStatus(200);

        $this->actingAs($this->operator)->post(route('festival-editions.store'), $payload)->assertStatus(403);
        $this->actingAs($this->viewer)->post(route('festival-editions.store'), $payload)->assertStatus(403);

        $this->actingAs($this->admin)->post(route('festival-editions.store'), $payload)
            ->assertRedirect(route('festival-editions.index'));

        $edition = FestivalEdition::where('year', 2028)->firstOrFail();

        $this->actingAs($this->operator)->put(route('festival-editions.update', $edition), [
            'year' => 2028,
            'edition_number' => 36,
            'name' => '不正更新',
            'status' => FestivalEditionStatus::Recruiting->value,
        ])->assertStatus(403);

        $this->actingAs($this->admin)->put(route('festival-editions.update', $edition), [
            'year' => 2028,
            'edition_number' => 36,
            'name' => '第36回 宿場まつり改',
            'status' => FestivalEditionStatus::Recruiting->value,
            'notes' => '募集中へ変更',
        ])->assertRedirect(route('festival-editions.index'));

        $this->assertDatabaseHas('festival_editions', [
            'id' => $edition->id,
            'name' => '第36回 宿場まつり改',
            'status' => FestivalEditionStatus::Recruiting->value,
        ]);

        $this->actingAs($this->operator)->delete(route('festival-editions.destroy', $edition))->assertStatus(403);
        $this->actingAs($this->admin)->delete(route('festival-editions.destroy', $edition))
            ->assertRedirect(route('festival-editions.index'));
        $this->assertDatabaseMissing('festival_editions', ['id' => $edition->id]);
    }
}
