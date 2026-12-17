<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\ParticipationDay;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\Schedule;
use App\Models\Staff;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableSortingAndPaginationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'MMMテスト管理者',
            'email' => 'admin-sort@example.com',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    /**
     * スタッフ一覧で列ソート・不正パラメータフォールバックおよび全件表示が機能すること
     */
    public function test_staff_index_supports_sorting_and_displays_all_records(): void
    {
        Staff::factory()->create(['name' => 'AAA佐藤', 'kana' => 'アアアサトウ']);
        Staff::factory()->create(['name' => 'ZZZ山本', 'kana' => 'ンンンヤマモト']);

        $ascRes = $this->actingAs($this->admin)->get(route('staff.index', ['sort' => 'name', 'direction' => 'asc']));
        $ascRes->assertStatus(200);
        $ascRes->assertSeeInOrder(['AAA佐藤', 'ZZZ山本']);

        $descRes = $this->actingAs($this->admin)->get(route('staff.index', ['sort' => 'name', 'direction' => 'desc']));
        $descRes->assertStatus(200);
        $descRes->assertSeeInOrder(['ZZZ山本', 'AAA佐藤']);

        // 不正カラム指定時はデフォルト (name asc) へフォールバック
        $invalidSortRes = $this->actingAs($this->admin)->get(route('staff.index', ['sort' => 'password;DROP TABLE staff', 'direction' => 'invalid']));
        $invalidSortRes->assertStatus(200);
        $invalidSortRes->assertSeeInOrder(['AAA佐藤', 'ZZZ山本']);

        // 表示件数プルダウン廃止に伴い、常に全件が返却されること
        $this->assertCount(2, $ascRes->viewData('staffMembers'));
    }

    /**
     * 出展・出店者一覧で列ソートおよび表示件数切替が機能すること
     */
    public function test_vendors_index_supports_sorting_and_per_page(): void
    {
        Vendor::create(['name' => 'AAA出展社', 'contact_person' => '田中', 'contact' => '090-1111-1111']);
        Vendor::create(['name' => 'ZZZ出展社', 'contact_person' => '鈴木', 'contact' => '090-9999-9999']);

        $descRes = $this->actingAs($this->admin)->get(route('vendors.index', ['sort' => 'name', 'direction' => 'desc', 'per_page' => 50]));
        $descRes->assertStatus(200);
        $descRes->assertSeeInOrder(['ZZZ出展社', 'AAA出展社']);
        $this->assertSame(50, $descRes->viewData('vendors')->perPage());
    }

    /**
     * 機材台帳一覧で列ソート（規格・寸法）および表示件数が機能すること
     */
    public function test_equipments_index_supports_sorting_and_per_page(): void
    {
        Equipment::factory()->committee()->create(['name' => '規格AAA備品', 'specification' => 'AAA規格', 'created_by' => $this->admin->id]);
        Equipment::factory()->committee()->create(['name' => '規格ZZZ備品', 'specification' => 'ZZZ規格', 'created_by' => $this->admin->id]);

        $descRes = $this->actingAs($this->admin)->get(route('equipments.index', ['sort' => 'specification', 'direction' => 'desc', 'per_page' => 50]));
        $descRes->assertStatus(200);
        $descRes->assertSeeInOrder(['規格ZZZ備品', '規格AAA備品']);
        $this->assertSame(50, $descRes->viewData('equipments')->perPage());
    }

    /**
     * スケジュール一覧でスコープの既定順序を上書きして列ソートおよび表示件数切替が機能すること
     */
    public function test_schedules_index_supports_sorting_overriding_upcoming_scope(): void
    {
        Schedule::factory()->create([
            'title' => 'ZZZ先の日程',
            'start_date' => now()->addDays(2)->toDateString(),
            'status' => 'planned',
            'created_by' => $this->admin->id,
        ]);
        Schedule::factory()->create([
            'title' => 'AAA後の日程',
            'start_date' => now()->addDays(10)->toDateString(),
            'status' => 'planned',
            'created_by' => $this->admin->id,
        ]);

        // 既定は日付昇順なので ZZZ が先だが、title asc 指定時は AAA が先に来る
        $res = $this->actingAs($this->admin)->get(route('schedules.index', ['sort' => 'title', 'direction' => 'asc', 'per_page' => 25]));
        $res->assertStatus(200);
        $res->assertSeeInOrder(['AAA後の日程', 'ZZZ先の日程']);
        $this->assertSame(25, $res->viewData('schedules')->perPage());
    }

    /**
     * ユーザー一覧で全件表示および列ソートが機能し、表示件数セレクトが存在しないこと
     */
    public function test_users_index_supports_sorting_without_per_page(): void
    {
        User::factory()->create(['name' => 'AAAユーザー', 'email' => 'aaa@example.com']);
        User::factory()->create(['name' => 'ZZZユーザー', 'email' => 'zzz@example.com']);

        // 既定は id desc だが、name asc 指定時は AAA が先に来る
        $res = $this->actingAs($this->admin)->get(route('users.index', ['sort' => 'name', 'direction' => 'asc']));
        $res->assertStatus(200);
        $res->assertSeeInOrder(['AAAユーザー', 'ZZZユーザー']);
        $res->assertDontSee('name="per_page"', false);
        $this->assertCount(3, $res->viewData('users'));
    }

    /**
     * ブース・設備マスター一覧で列ソートおよび50件固定表示が機能すること
     */
    public function test_booth_facility_masters_index_supports_sorting_and_per_page(): void
    {
        $edition = FestivalEdition::factory()->create();
        $area = Area::create([
            'name' => 'メイン通りA列',
            'display_order' => 10,
            'is_active' => true,
        ]);

        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => 'あいう早番ブース',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'participation_days' => ParticipationDay::Day2->value,
            'booth_type' => BoothType::Tent->value,
        ]);
        BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => 'わをん遅番ブース',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'participation_days' => ParticipationDay::Day1->value,
            'booth_type' => BoothType::Tent->value,
        ]);

        $res = $this->actingAs($this->admin)->get(route('booth-facility-masters.index', [
            'festival_edition_id' => $edition->id,
            'sort' => 'name',
            'direction' => 'desc',
            'per_page' => 25,
        ]));
        $res->assertStatus(200);
        $res->assertSeeInOrder(['わをん遅番ブース', 'あいう早番ブース']);
        $res->assertDontSee('name="per_page"', false);
        $this->assertSame(50, $res->viewData('masters')->perPage());

        $daySortRes = $this->actingAs($this->admin)->get(route('booth-facility-masters.index', [
            'festival_edition_id' => $edition->id,
            'sort' => 'participation_days',
            'direction' => 'asc',
        ]));
        $daySortRes->assertStatus(200);
        $daySortRes->assertSeeInOrder(['わをん遅番ブース', 'あいう早番ブース']);
    }
}
