<?php

namespace Tests\Feature;

use App\Enums\BoothCategory;
use App\Enums\BoothType;
use App\Enums\Goza\GozaVendorRelationType;
use App\Enums\LayoutItemStatus;
use App\Enums\LayoutItemType;
use App\Models\FestivalEdition;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\SiteBaseMap;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorRelation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VenueWorkspaceAndMasterTabsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private FestivalEdition $edition;

    private Timetable $timetable;

    private SiteBaseMap $baseMap;

    private SiteBaseMap $altBaseMap;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->edition = FestivalEdition::factory()->create([
            'name' => '第50回テスト開催',
            'year' => 2026,
        ]);

        $this->baseMap = SiteBaseMap::factory()->asDefault()->create([
            'name' => '標準商店街平面図',
            'cad_version' => '260813',
        ]);

        $this->altBaseMap = SiteBaseMap::factory()->create([
            'name' => '改訂商店街平面図',
            'cad_version' => '260927',
        ]);

        $this->timetable = Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $this->baseMap->id,
            'name' => '本祭1日目',
            'status' => 'active',
            'target_date' => '2026-10-17',
        ]);
    }

    public function test_venue_five_tabs_and_ok_alert_badge_render_on_all_venue_screens(): void
    {
        $layoutsGroupRoutes = [
            route('timetables.layouts.index', $this->timetable),
            route('timetables.goza.extinguishers.index', $this->timetable),
        ];
        $layoutsTabLabels = [
            '配置一覧・集計',
            '消火器算定・制約',
        ];

        $mapsGroupRoutes = [
            route('timetables.site-maps.editor', $this->timetable),
            route('timetables.cone-maps.editor', $this->timetable),
        ];
        $mapsTabLabels = [
            '白地図エディタ',
            'カラーコーン配置',
        ];

        foreach ([
            [$layoutsGroupRoutes, $layoutsTabLabels],
            [$mapsGroupRoutes, $mapsTabLabels],
        ] as [$routes, $tabLabels]) {
            foreach ($routes as $url) {
                $response = $this->actingAs($this->admin)->get($url);
                $response->assertStatus(200);

                foreach ($tabLabels as $label) {
                    $response->assertSee($label);
                }

                $response->assertSee('data-placement-alert-badge', false);
                if ($tabLabels === $layoutsTabLabels) {
                    $response->assertSee('data-placement-alert-count', false);
                }
                $response->assertSee('✓ 制約OK');
                $response->assertSee('bg-emerald-50', false);
                $this->assertStringNotContainsString('rose-', $response->getContent());
            }
        }

        // マップエディタから data-csrf-token 属性が撤去されていること
        $siteMapHtml = $this->actingAs($this->admin)
            ->get(route('timetables.site-maps.editor', $this->timetable))
            ->getContent();
        $this->assertStringNotContainsString('data-csrf-token=', $siteMapHtml);

        $coneMapHtml = $this->actingAs($this->admin)
            ->get(route('timetables.cone-maps.editor', $this->timetable))
            ->getContent();
        $this->assertStringNotContainsString('data-csrf-token=', $coneMapHtml);
    }

    public function test_goza_day_ops_tabs_exclude_extinguisher_tab(): void
    {
        $dayOpsRoutes = [
            route('timetables.goza.checkin.index', $this->timetable),
            route('timetables.goza.setup-patrol.index', $this->timetable),
            route('timetables.goza.incidents.index', $this->timetable),
        ];

        foreach ($dayOpsRoutes as $url) {
            $response = $this->actingAs($this->admin)->get($url);
            $response->assertStatus(200);

            preg_match('/<nav aria-label="同グループ内サブナビゲーション".*?<\/nav>/s', $response->getContent(), $navMatches);
            $this->assertNotEmpty($navMatches);
            $subNavHtml = $navMatches[0];

            $this->assertStringContainsString('当日受付・集金', $subNavHtml);
            $this->assertStringContainsString('設営巡回・消火器', $subNavHtml);
            $this->assertStringContainsString('インシデント記録', $subNavHtml);
            $this->assertStringNotContainsString('消火器算定・制約', $subNavHtml);
            $this->assertStringNotContainsString('data-placement-alert-badge', $subNavHtml);
        }
    }

    public function test_placement_mutations_return_live_alert_summary_and_detect_cad_proximity(): void
    {
        $layoutMap = LayoutMap::create([
            'timetable_id' => $this->timetable->id,
            'name' => '配置図',
        ]);
        $areaNorth = LayoutArea::create(['name' => '北エリア', 'display_order' => 1, 'is_active' => true]);
        $areaSouth = LayoutArea::create(['name' => '南エリア', 'display_order' => 2, 'is_active' => true]);

        $vendorA = Vendor::factory()->create(['name' => '出店者A']);
        $vendorB = Vendor::factory()->create(['name' => '出店者B']);
        VendorRelation::create([
            'vendor_id' => $vendorA->id,
            'related_vendor_id' => $vendorB->id,
            'relation_type' => GozaVendorRelationType::Avoid->value,
            'reason' => '煙・匂い干渉',
        ]);

        $itemA = LayoutItem::create([
            'layout_map_id' => $layoutMap->id,
            'layout_area_id' => $areaNorth->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A01',
            'vendor_id' => $vendorA->id,
            'status' => LayoutItemStatus::Confirmed,
            'category' => BoothCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
        ]);

        $itemB = LayoutItem::create([
            'layout_map_id' => $layoutMap->id,
            'layout_area_id' => $areaSouth->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'B90',
            'vendor_id' => $vendorB->id,
            'status' => LayoutItemStatus::Confirmed,
            'category' => BoothCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
        ]);

        // 1. まず離して配置 (200pt超) -> avoid_count = 0
        $storeARes = $this->actingAs($this->admin)->postJson(
            route('timetables.site-maps.placements.store', $this->timetable),
            [
                'shape_type' => 'booth_standard',
                'display_text' => 'A01',
                'pos_x' => 100,
                'pos_y' => 100,
                'width' => 20,
                'height' => 20,
                'layout_item_id' => $itemA->id,
            ]
        );
        $storeARes->assertCreated()
            ->assertJsonPath('placement_alerts.avoid_count', 0);

        $storeBRes = $this->actingAs($this->admin)->postJson(
            route('timetables.site-maps.placements.store', $this->timetable),
            [
                'shape_type' => 'booth_standard',
                'display_text' => 'B90',
                'pos_x' => 450,
                'pos_y' => 450,
                'width' => 20,
                'height' => 20,
                'layout_item_id' => $itemB->id,
            ]
        );
        $storeBRes->assertCreated()
            ->assertJsonPath('placement_alerts.avoid_count', 0);
        $placementBId = (int) $storeBRes->json('placement.id');

        // 2. 近接移動 (<= 100pt) -> avoid_count = 1
        $updateRes = $this->actingAs($this->admin)->putJson(
            route('timetables.site-maps.placements.update', [$this->timetable, $placementBId]),
            [
                'pos_x' => 130,
                'pos_y' => 120,
            ]
        );
        $updateRes->assertOk()
            ->assertJsonPath('placement_alerts.avoid_count', 1)
            ->assertJsonPath('placement_alerts.total', 1);

        // 会場タブバーに赤バッジが表示されること（rose-* は使わない）
        $editorRes = $this->actingAs($this->admin)->get(route('timetables.site-maps.editor', $this->timetable));
        $editorRes->assertStatus(200)
            ->assertSee('⚠️ 制約 1件')
            ->assertSee('bg-red-50', false);
        $this->assertStringNotContainsString('rose-', $editorRes->getContent());

        // 3. bulkUpdate で離す -> avoid_count = 0
        $bulkRes = $this->actingAs($this->admin)->putJson(
            route('timetables.site-maps.placements.bulk-update', $this->timetable),
            [
                'items' => [
                    ['id' => $placementBId, 'pos_x' => 500, 'pos_y' => 500],
                ],
            ]
        );
        $bulkRes->assertOk()
            ->assertJsonPath('placement_alerts.avoid_count', 0);

        // 4. destroy & clear も placement_alerts を返却すること
        $destroyRes = $this->actingAs($this->admin)->deleteJson(
            route('timetables.site-maps.placements.destroy', [$this->timetable, $placementBId])
        );
        $destroyRes->assertOk()
            ->assertJsonStructure(['success', 'placement_alerts' => ['total', 'avoid_count', 'screen_warning_count', 'prefer_unmet_count']]);

        $clearRes = $this->actingAs($this->admin)->postJson(
            route('timetables.site-maps.clear-placements', $this->timetable)
        );
        $clearRes->assertOk()
            ->assertJsonPath('placement_alerts.total', 0);
    }

    public function test_map_controllers_update_base_map_returns_json_only(): void
    {
        $siteRes = $this->actingAs($this->admin)->patchJson(
            route('timetables.site-maps.base-map.update', $this->timetable),
            ['site_base_map_id' => $this->altBaseMap->id]
        );
        $siteRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('site_base_map.id', $this->altBaseMap->id);

        $coneRes = $this->actingAs($this->admin)->patchJson(
            route('timetables.cone-maps.base-map.update', $this->timetable),
            ['site_base_map_id' => $this->baseMap->id]
        );
        $coneRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('site_base_map.id', $this->baseMap->id);
    }

    public function test_all_seven_master_and_operation_section_tabs_groups_render_with_strict_csp(): void
    {
        $groups = [
            [
                ['url' => route('calendar.index'), 'label' => '総合カレンダー'],
                ['url' => route('schedules.index'), 'label' => 'スケジュール管理'],
            ],
            [
                ['url' => route('staff.index'), 'label' => 'スタッフ名簿'],
                ['url' => route('organizations.index'), 'label' => '組織管理・組織図'],
                ['url' => route('lanes.index'), 'label' => '担当班マスター'],
            ],
            [
                ['url' => route('equipments.index'), 'label' => '機材・備品'],
                ['url' => route('equipment-patterns.index'), 'label' => '搬出入パターン'],
                ['url' => route('locations.index'), 'label' => '拠点マスター'],
                ['url' => route('layout-areas.index'), 'label' => '会場エリア'],
                ['url' => route('site-base-maps.index'), 'label' => '白地図マスター'],
            ],
            [
                ['url' => route('vendors.index'), 'label' => '出展・出店者マスター'],
                ['url' => route('goza.pricing.index'), 'label' => '料金・貸出単価設定'],
            ],
            [
                ['url' => route('festival-editions.index'), 'label' => '開催回次'],
                ['url' => route('timetables.index'), 'label' => '運行日程'],
                ['url' => route('users.index'), 'label' => 'ユーザー管理'],
            ],
            [
                ['url' => route('goza.applications.index', ['festival_edition_id' => $this->edition->id]), 'label' => '申込一覧・審査'],
                ['url' => route('goza.applications.import', ['festival_edition_id' => $this->edition->id]), 'label' => 'Web申込CSVインポート'],
            ],
            [
                ['url' => route('goza.equipments.summary', ['festival_edition_id' => $this->edition->id]), 'label' => '貸出備品集計・発注'],
                ['url' => route('goza.settlement.index', ['festival_edition_id' => $this->edition->id]), 'label' => '事後精算・年度評価'],
            ],
        ];

        foreach ($groups as $tabs) {
            foreach ($tabs as $current) {
                $response = $this->actingAs($this->admin)->get($current['url']);
                $response->assertStatus(200);

                $html = $response->getContent();
                foreach ($tabs as $expectedTab) {
                    $response->assertSee($expectedTab['label']);
                }

                $response->assertSee('aria-current="page"', false);
                preg_match('/<nav aria-label="[^"]*セクション".*?<\/nav>/s', $html, $sectionNavMatches);
                $this->assertNotEmpty($sectionNavMatches);
                $this->assertStringNotContainsString('rose-', $sectionNavMatches[0]);
                $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
                $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
                $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
            }
        }
    }

    public function test_global_search_includes_equipment_patterns_and_location_types_shortcuts(): void
    {
        $patternRes = $this->actingAs($this->admin)
            ->getJson(route('search.quick', ['q' => '搬出入パターン']));
        $patternRes->assertOk();
        $patternUrls = collect($patternRes->json('groups'))->flatMap(fn (array $g): array => $g['items'])->pluck('url');
        $this->assertTrue($patternUrls->contains(route('equipment-patterns.index')));

        $typeRes = $this->actingAs($this->admin)
            ->getJson(route('search.quick', ['q' => '拠点タイプ']));
        $typeRes->assertOk();
        $typeUrls = collect($typeRes->json('groups'))->flatMap(fn (array $g): array => $g['items'])->pluck('url');
        $this->assertTrue($typeUrls->contains(route('locations.index')));
    }
}
