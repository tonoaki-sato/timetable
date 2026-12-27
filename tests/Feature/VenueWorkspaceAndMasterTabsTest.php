<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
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

    private SiteMap $boothSiteMap;

    private SiteMap $coneSiteMap;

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
            'name' => '本祭1日目',
            'target_date' => '2026-10-17',
        ]);

        $this->boothSiteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $this->baseMap->id,
            'title' => 'ブース・設備配置図テスト',
        ]);

        $this->coneSiteMap = SiteMap::factory()->cone()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $this->baseMap->id,
            'title' => 'カラーコーン配置図テスト',
        ]);
    }

    public function test_venue_tabs_render_cleanly_without_extinguisher_or_alert_badge(): void
    {
        $mastersGroupRoutes = [
            route('booth-facility-masters.index', ['festival_edition_id' => $this->edition->id]),
        ];
        $mastersTabLabels = [
            'ブース・設備マスター',
        ];

        $mapsGroupRoutes = [
            route('site-maps.editor', $this->boothSiteMap),
            route('site-maps.editor', $this->coneSiteMap),
        ];
        $mapsTabLabels = [
            '配置図',
        ];

        foreach ([
            [$mastersGroupRoutes, $mastersTabLabels],
            [$mapsGroupRoutes, $mapsTabLabels],
        ] as [$routes, $tabLabels]) {
            foreach ($routes as $url) {
                $response = $this->actingAs($this->admin)->get($url);
                $response->assertStatus(200);

                foreach ($tabLabels as $label) {
                    $response->assertSee($label);
                }

                $response->assertDontSee('消火器算定・制約');
                $response->assertDontSee('data-placement-alert-badge', false);
                $response->assertDontSee('data-placement-alert-count', false);
                $this->assertStringNotContainsString('rose-', $response->getContent());
            }
        }

        // マップエディタから data-csrf-token 属性が撤去されていること
        $siteMapHtml = $this->actingAs($this->admin)
            ->get(route('site-maps.editor', $this->boothSiteMap))
            ->getContent();
        $this->assertStringNotContainsString('data-csrf-token=', $siteMapHtml);

        $coneMapHtml = $this->actingAs($this->admin)
            ->get(route('site-maps.editor', $this->coneSiteMap))
            ->getContent();
        $this->assertStringNotContainsString('data-csrf-token=', $coneMapHtml);
    }

    public function test_goza_day_ops_tabs_exclude_extinguisher_tab(): void
    {
        $dayOpsRoutes = [
            route('goza.checkin.index', ['festival_edition_id' => $this->edition->id]),
            route('goza.incidents.index', ['festival_edition_id' => $this->edition->id]),
        ];

        foreach ($dayOpsRoutes as $url) {
            $response = $this->actingAs($this->admin)->get($url);
            $response->assertStatus(200);

            preg_match('/<nav aria-label="当日運営セクション切り替え".*?<\/nav>/s', $response->getContent(), $navMatches);
            $this->assertNotEmpty($navMatches);
            $subNavHtml = $navMatches[0];

            $this->assertStringContainsString('当日受付・集金', $subNavHtml);
            $this->assertStringNotContainsString('設営確認巡回', $subNavHtml);
            $this->assertStringContainsString('インシデント記録', $subNavHtml);
            $this->assertStringNotContainsString('消火器算定・制約', $subNavHtml);
            $this->assertStringNotContainsString('data-placement-alert-badge', $subNavHtml);
            $this->assertStringNotContainsString('id="timetable-day-switcher"', $response->getContent());
        }
    }

    public function test_placement_mutations_succeed_without_placement_alerts(): void
    {
        $areaNorth = Area::create(['name' => '北エリア', 'display_order' => 1, 'is_active' => true]);

        $vendorA = Vendor::factory()->create(['name' => '出店者A']);
        $masterA = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $areaNorth->id,
            'vendor_id' => $vendorA->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
        ]);

        $storeRes = $this->actingAs($this->admin)->postJson(
            route('site-maps.booth-placements.store', $this->boothSiteMap),
            [
                'shape' => SiteMapShape::BoothWithTent->value,
                'label_override' => 'A01',
                'pos_x' => 100,
                'pos_y' => 100,
                'width' => 20,
                'height' => 20,
                'booth_facility_master_id' => $masterA->id,
            ]
        );
        $storeRes->assertCreated()->assertJsonPath('success', true);
        $this->assertArrayNotHasKey('placement_alerts', $storeRes->json());

        $placementId = (int) $storeRes->json('placement.id');

        $updateRes = $this->actingAs($this->admin)->putJson(
            route('site-maps.booth-placements.update', [$this->boothSiteMap, $placementId]),
            ['pos_x' => 130, 'pos_y' => 120]
        );
        $updateRes->assertOk()->assertJsonPath('success', true);
        $this->assertArrayNotHasKey('placement_alerts', $updateRes->json());

        $bulkRes = $this->actingAs($this->admin)->putJson(
            route('site-maps.booth-placements.bulk-update', $this->boothSiteMap),
            ['items' => [['id' => $placementId, 'pos_x' => 500, 'pos_y' => 500]]]
        );
        $bulkRes->assertOk()->assertJsonPath('success', true);
        $this->assertArrayNotHasKey('placement_alerts', $bulkRes->json());

        $destroyRes = $this->actingAs($this->admin)->deleteJson(
            route('site-maps.booth-placements.destroy', [$this->boothSiteMap, $placementId])
        );
        $destroyRes->assertOk()->assertJsonPath('success', true);
        $this->assertArrayNotHasKey('placement_alerts', $destroyRes->json());

        $clearRes = $this->actingAs($this->admin)->postJson(
            route('site-maps.booth-placements.clear', $this->boothSiteMap)
        );
        $clearRes->assertOk()->assertJsonPath('success', true);
        $this->assertArrayNotHasKey('placement_alerts', $clearRes->json());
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
                ['url' => route('sections.index'), 'label' => '担当班マスター'],
            ],
            [
                ['url' => route('equipments.requirements.index', ['festival_edition_id' => $this->edition->id]), 'label' => '年次必要数・在庫'],
                ['url' => route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id]), 'label' => 'レンタル数量・料金'],
            ],
            [
                ['url' => route('equipments.index'), 'label' => '機材・備品'],
                ['url' => route('locations.index'), 'label' => '拠点マスター'],
                ['url' => route('areas.index'), 'label' => 'エリアマスター'],
                ['url' => route('site-base-maps.index'), 'label' => '白地図マスター'],
            ],
            [
                ['url' => route('vendors.index'), 'label' => '出展・出店者マスター'],
                ['url' => route('goza.pricing.index'), 'label' => '料金・貸出単価設定'],
            ],
            [
                ['url' => route('festival-editions.index'), 'label' => '開催回次'],
                ['url' => route('users.index'), 'label' => 'ユーザー管理'],
            ],
            [
                ['url' => route('goza.applications.index', ['festival_edition_id' => $this->edition->id]), 'label' => '申込一覧・審査'],
                ['url' => route('goza.applications.import', ['festival_edition_id' => $this->edition->id]), 'label' => 'Web申込CSVインポート'],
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

        // 純化検証: マスタータブに年次業務が混在していないこと、運行日程が独立画面になっていること
        $equipRes = $this->actingAs($this->admin)->get(route('equipments.index'));
        preg_match('/<nav aria-label="機材・拠点・会場セクション".*?<\/nav>/s', $equipRes->getContent(), $equipNav);
        $this->assertNotEmpty($equipNav);
        $this->assertStringNotContainsString('年次必要数・在庫', $equipNav[0]);
        $this->assertStringNotContainsString('レンタル数量・料金', $equipNav[0]);

        $editionRes = $this->actingAs($this->admin)->get(route('festival-editions.index'));
        preg_match('/<nav aria-label="開催・システム管理セクション".*?<\/nav>/s', $editionRes->getContent(), $sysNav);
        $this->assertNotEmpty($sysNav);
        $this->assertStringNotContainsString('運行日程', $sysNav[0]);

        $timetablesRes = $this->actingAs($this->admin)->get(route('timetables.index'));
        $timetablesRes->assertOk()->assertDontSee('開催・システム管理セクション');
    }

    public function test_global_search_includes_logistics_and_location_types_shortcuts(): void
    {
        $logisticsRes = $this->actingAs($this->admin)
            ->getJson(route('search.quick', ['q' => '搬入出']));
        $logisticsRes->assertOk();
        $logisticsUrls = collect($logisticsRes->json('groups'))->flatMap(fn (array $g): array => $g['items'])->pluck('url');
        $this->assertTrue($logisticsUrls->contains(route('site-maps.index', ['festival_edition_id' => $this->edition->id, 'map_type' => 'logistics_route'])));

        $rentalRes = $this->actingAs($this->admin)
            ->getJson(route('search.quick', ['q' => 'レンタル']));
        $rentalRes->assertOk();
        $rentalUrls = collect($rentalRes->json('groups'))->flatMap(fn (array $g): array => $g['items'])->pluck('url');
        $this->assertTrue($rentalUrls->contains(route('equipments.rentals.index', ['festival_edition_id' => $this->edition->id])));

        $typeRes = $this->actingAs($this->admin)
            ->getJson(route('search.quick', ['q' => '拠点タイプ']));
        $typeRes->assertOk();
        $typeUrls = collect($typeRes->json('groups'))->flatMap(fn (array $g): array => $g['items'])->pluck('url');
        $this->assertTrue($typeUrls->contains(route('locations.index')));
    }
}
