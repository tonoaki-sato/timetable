<?php

namespace Tests\Feature;

use App\Enums\BoothCategory;
use App\Enums\BoothType;
use App\Enums\Goza\GozaContactMethod;
use App\Enums\Goza\GozaEvaluationGrade;
use App\Enums\Goza\GozaMemberType;
use App\Enums\Goza\GozaVendorRelationType;
use App\Enums\LayoutItemStatus;
use App\Enums\LayoutItemType;
use App\Models\FestivalEdition;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    /**
     * 出展・出店者マスター画面が表示され、タイトルと新規登録ボタンが存在すること
     */
    public function test_vendors_list_screen_can_be_rendered(): void
    {
        $vendor = Vendor::create([
            'name' => '水浅青果',
            'contact_person' => '水浅 太郎',
            'contact' => '090-1111-2222',
            'notes' => '軽トラ朝搬入。複数コマ展開。',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('vendors.index'));

        $response->assertStatus(200);
        $response->assertSee('出展・出店者マスター');
        $response->assertSee('新規登録');
        $response->assertSee('水浅青果');
        $response->assertSee('水浅 太郎');
        $response->assertSee('090-1111-2222');

        // モーダル要素とスクリプトが正しくレンダリングされていること
        $response->assertSee('modal-vendor-detail');
        $response->assertSee('modal-vendor-form');
        $response->assertSee('btn-open-create-vendor');

        // 出展者名リンクが黒色ベース（text-slate-800）および操作ボタン（✏️ 編集 / 🗑️ 削除）が表示されていること
        $response->assertSee('text-slate-800');
        $response->assertSee('✏️');
        $response->assertSee('🗑️');

        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'vendors.js') || str_contains($content, 'vendors-'),
            'vendors.js script should be rendered on the page.'
        );
    }

    /**
     * 出展・出店者の新規登録・更新・削除（CRUD）ができること
     */
    public function test_vendor_crud(): void
    {
        // 1. 新規登録
        $response = $this->actingAs($this->user)
            ->post(route('vendors.store'), [
                'name' => 'ハングリータイガー',
                'contact_person' => '営業部 鈴木',
                'contact' => '090-0000-0001',
                'notes' => '車両電源使用。大型キッチンカー。',
            ]);

        $response->assertRedirect(route('vendors.index'));
        $this->assertDatabaseHas('vendors', [
            'name' => 'ハングリータイガー',
            'contact_person' => '営業部 鈴木',
            'contact' => '090-0000-0001',
        ]);

        $vendor = Vendor::where('name', 'ハングリータイガー')->firstOrFail();

        // 2. 更新
        $response = $this->actingAs($this->user)
            ->put(route('vendors.update', $vendor), [
                'name' => 'ハングリータイガー 本店',
                'contact_person' => '店長 田中',
                'contact' => '090-9999-8888',
                'notes' => '更新済み特記事項',
            ]);

        $response->assertRedirect(route('vendors.index'));
        $this->assertDatabaseHas('vendors', [
            'id' => $vendor->id,
            'name' => 'ハングリータイガー 本店',
            'contact_person' => '店長 田中',
            'contact' => '090-9999-8888',
        ]);

        // 3. 削除
        $response = $this->actingAs($this->user)
            ->delete(route('vendors.destroy', $vendor));

        $response->assertRedirect(route('vendors.index'));
        $this->assertDatabaseMissing('vendors', [
            'id' => $vendor->id,
        ]);
    }

    /**
     * 1つの出展・出店者が複数コマ（ブース）に異なる展示・品目・形態で配置できること
     */
    public function test_vendor_multiple_booths(): void
    {
        $timetable = Timetable::factory()->create([
            'created_by' => $this->user->id,
        ]);

        $map = LayoutMap::create([
            'timetable_id' => $timetable->id,
            'name' => 'メイン配置図',
            'version_tag' => 'v1.0',
        ]);

        $areaA = LayoutArea::create([
            'name' => 'メイン通りA列',
            'display_order' => 1,
            'is_active' => true,
        ]);

        $areaPark = LayoutArea::create([
            'name' => '北川駐車場内',
            'display_order' => 2,
            'is_active' => true,
        ]);

        $vendor = Vendor::create([
            'name' => '水浅青果',
            'contact_person' => '水浅 太郎',
            'contact' => '090-1111-2222',
        ]);

        // コマ1: A01（テント・調理済品・新鮮野菜）
        $booth1 = LayoutItem::create([
            'layout_map_id' => $map->id,
            'layout_area_id' => $areaA->id,
            'item_type' => LayoutItemType::Booth,
            'vendor_id' => $vendor->id,
            'code' => 'A01',
            'name' => '水浅青果 本店',
            'category' => BoothCategory::GozaCookedFood->value,
            'booth_type' => BoothType::Tent->value,
            'status' => LayoutItemStatus::Confirmed,
            'notes' => '新鮮野菜、果物詰め合わせ',
        ]);

        // コマ2: A03（テント・調理済品・漬物加工品）
        $booth2 = LayoutItem::create([
            'layout_map_id' => $map->id,
            'layout_area_id' => $areaA->id,
            'item_type' => LayoutItemType::Booth,
            'vendor_id' => $vendor->id,
            'code' => 'A03',
            'name' => '水浅青果 加工品',
            'category' => BoothCategory::GozaCookedFood->value,
            'booth_type' => BoothType::Tent->value,
            'status' => LayoutItemStatus::Confirmed,
            'notes' => '漬物、乾燥野菜加工品',
        ]);

        // コマ3: KC-03（キッチンカー・企業ブース・生搾りジュース）
        $booth3 = LayoutItem::create([
            'layout_map_id' => $map->id,
            'layout_area_id' => $areaPark->id,
            'item_type' => LayoutItemType::Booth,
            'vendor_id' => $vendor->id,
            'code' => 'KC-03',
            'name' => '水浅青果 ジュースカー',
            'category' => BoothCategory::CorporateBooth->value,
            'booth_type' => BoothType::KitchenCar->value,
            'status' => LayoutItemStatus::Confirmed,
            'notes' => '生搾り果実ジュース、カット果物',
        ]);

        // リレーションの検証 (1:N)
        $this->assertCount(3, $vendor->fresh()->items);

        // 出展・出店者マスター画面では配置ブース（展開ブース）列が表示されないこと
        $response = $this->actingAs($this->user)
            ->get(route('vendors.index'));

        $response->assertStatus(200);
        $response->assertDontSee('展開ブース');
        $response->assertDontSee('3箇所');
        $response->assertDontSee('A01');
        $response->assertDontSee('A03');
        $response->assertDontSee('KC-03');
        $response->assertDontSee('配置ブース一覧');
    }

    /**
     * 拡張属性・開催回別評価・相性NGの登録削除およびviewerロールへの個人情報マスクが機能すること
     */
    public function test_vendor_extended_attributes_evaluations_relations_and_viewer_masking(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        // operatorは要注意フラグを設定しても保存されない（admin限定）
        $this->actingAs($operator)->post(route('vendors.store'), [
            'name' => '宿場商店街カフェ',
            'name_kana' => 'シュクバカフェ',
            'member_type' => GozaMemberType::Member->value,
            'is_roadside' => '1',
            'roadside_landmark' => '宿場通り中程',
            'contact_person' => '山田 花子',
            'contact' => '045-123-9999',
            'email' => 'cafe@example.com',
            'contact_method' => GozaContactMethod::PhoneOnly->value,
            'address' => '横浜市保土ケ谷区岩井町99',
            'is_watchlisted' => '1',
        ])->assertRedirect(route('vendors.index'));

        $vendor = Vendor::where('name', '宿場商店街カフェ')->firstOrFail();
        $otherVendor = Vendor::factory()->create(['name' => '近隣テスト商店']);

        $this->assertFalse($vendor->is_watchlisted);
        $this->assertTrue($vendor->is_roadside);
        $this->assertSame(GozaMemberType::Member->value, $vendor->member_type);

        // adminのみ要注意フラグを更新可能
        $this->actingAs($this->user)->put(route('vendors.update', $vendor), [
            'name' => '宿場商店街カフェ',
            'member_type' => GozaMemberType::Member->value,
            'contact_method' => GozaContactMethod::PhoneOnly->value,
            'is_watchlisted' => '1',
        ])->assertRedirect(route('vendors.index'));
        $this->assertTrue($vendor->fresh()->is_watchlisted);

        // 評価・相性NGの登録＆削除
        $this->actingAs($operator)->post(route('vendors.evaluations.store', $vendor), [
            'festival_edition_id' => $edition->id,
            'grade' => GozaEvaluationGrade::Caution->value,
            'issue_tags' => '越境,ゴミルール違反',
            'notes' => '要声掛け対象',
        ])->assertRedirect(route('vendors.index'));

        $this->assertDatabaseHas('vendor_evaluations', [
            'vendor_id' => $vendor->id,
            'festival_edition_id' => $edition->id,
            'grade' => GozaEvaluationGrade::Caution->value,
        ]);

        // 自分自身への相性設定は拒否される
        $this->actingAs($operator)->post(route('vendors.relations.store', $vendor), [
            'related_vendor_id' => $vendor->id,
            'relation_type' => GozaVendorRelationType::Avoid->value,
        ])->assertSessionHasErrors('related_vendor_id');

        $this->actingAs($operator)->post(route('vendors.relations.store', $vendor), [
            'related_vendor_id' => $otherVendor->id,
            'relation_type' => GozaVendorRelationType::Avoid->value,
            'reason' => '過去にトラブルあり',
        ])->assertRedirect(route('vendors.index'));

        $this->assertDatabaseHas('vendor_relations', [
            'vendor_id' => $vendor->id,
            'related_vendor_id' => $otherVendor->id,
            'relation_type' => GozaVendorRelationType::Avoid->value,
        ]);

        // viewerは個人情報・評価詳細・要注意フラグを閲覧できないこと
        $viewerRes = $this->actingAs($viewer)->get(route('vendors.index'));
        $viewerRes->assertStatus(200);
        $viewerRes->assertSee('宿場商店街カフェ');
        $viewerRes->assertDontSee('045-123-9999');
        $viewerRes->assertDontSee('cafe@example.com');
        $viewerRes->assertDontSee('要声掛け対象');
        $viewerRes->assertDontSee('過去にトラブルあり');
    }
}
