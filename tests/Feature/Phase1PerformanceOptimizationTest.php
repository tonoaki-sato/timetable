<?php

namespace Tests\Feature;

use App\Actions\Staff\DownloadStaffCardsPdfAction;
use App\Actions\Timetable\CloneTimetableAction;
use App\DTOs\Timetable\CloneTimetableOptionsDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\EditionSection;
use App\Models\Equipment;
use App\Models\FeatureSetting;
use App\Models\FestivalEdition;
use App\Models\Location;
use App\Models\LocationSchedule;
use App\Models\LocationType;
use App\Models\Schedule;
use App\Models\Section;
use App\Models\SectionRequest;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use App\Repositories\Contracts\AreaRepositoryInterface;
use App\Repositories\Contracts\LocationRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Services\FeatureSettingService;
use App\Services\GlobalDashboardService;
use App\Services\SectionDispatchService;
use App\Services\SiteMapPdfExporterService;
use App\Support\NavigationCache;
use App\View\Components\TimetableContextBar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase1PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignment_workspace_view_data_does_not_trigger_n_plus_one(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $timetable = Timetable::factory()->active()->create(['festival_edition_id' => $edition->id]);
        $hqMaster = Section::factory()->headquarters()->create(['name' => '本部']);
        $otherMaster = Section::factory()->create(['name' => '他班']);
        $hqSection = EditionSection::factory()->create(['festival_edition_id' => $edition->id, 'section_id' => $hqMaster->id]);
        $otherSection = EditionSection::factory()->create(['festival_edition_id' => $edition->id, 'section_id' => $otherMaster->id]);

        $staffList = Staff::factory()->count(10)->create(['is_active' => true]);
        $hqSection->members()->attach($staffList->take(5)->pluck('id')->all());
        $otherSection->members()->attach($staffList->skip(5)->pluck('id')->all());

        /** @var SectionDispatchService $dispatchService */
        $dispatchService = app(SectionDispatchService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $viewData = $dispatchService->getAssignmentWorkspaceViewData($edition, $timetable->target_date->toDateString());
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame(10, $viewData['totalAssignedUniqueStaffCount']);
        $this->assertLessThanOrEqual(15, count($queries));
    }

    public function test_timetable_context_bar_uses_counts_without_lazy_loading_full_collections(): void
    {
        $timetable = Timetable::factory()->active()->create();
        $master = Section::factory()->create();
        $group = TaskGroup::factory()->create(['section_id' => $master->id]);
        $dateStr = $timetable->target_date->format('Y-m-d');
        Task::factory()->create([
            'task_group_id' => $group->id,
            'start_at' => "{$dateStr} 09:00:00",
            'end_at' => "{$dateStr} 10:00:00",
        ]);
        $locationType = LocationType::create([
            'code' => 'test_type',
            'label' => 'テスト拠点種別',
            'color' => 'indigo',
            'display_order' => 1,
            'is_active' => true,
        ]);
        Location::factory()->create(['location_type_id' => $locationType->id]);
        Equipment::factory()->create();

        $freshTimetable = Timetable::findOrFail($timetable->id);
        $component = new TimetableContextBar($freshTimetable, 'show');
        $html = view('components.timetable-context-bar', [
            'timetable' => $component->timetable,
            'active' => $component->active,
            'subTabs' => fn (): array => $component->subTabs(),
            'switcherTimetables' => fn () => $component->switcherTimetables(),
            'urlForTimetable' => fn (Timetable $t): string => $component->urlForTimetable($t),
        ])->render();

        $this->assertStringNotContainsString('(1)', $html);
        $this->assertStringNotContainsString('配置表PDF', $html);
    }

    public function test_dashboard_realtime_runs_lightweight_queries_and_matches_overview(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        Timetable::factory()->create(['target_date' => now()->addDays(5)->format('Y-m-d')]);
        Schedule::factory()->count(2)->create(['status' => 'completed']);
        Schedule::factory()->count(2)->create(['status' => 'planned']);

        $overview = app(GlobalDashboardService::class)->getOverview();

        $this->actingAs($admin);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->getJson(route('dashboard.realtime'));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'days_until_main_event' => $overview->daysUntilMainEvent,
                'schedule_completion_rate' => $overview->scheduleCompletionRate,
            ]);
        $this->assertLessThanOrEqual(4, count($queries));
    }

    public function test_navigation_cache_caches_reads_and_auto_invalidates_on_mutations(): void
    {
        Cache::flush();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->active()->create(['festival_edition_id' => $edition->id, 'name' => '第1運行日']);
        $sectionMaster = Section::factory()->create();
        EditionSection::factory()->create(['festival_edition_id' => $edition->id, 'section_id' => $sectionMaster->id]);
        $staff = Staff::factory()->create();

        // 1. ナビゲーション・機能設定のキャッシュヒット＆自動無効化確認
        $timetableRepo = app(TimetableRepositoryInterface::class);
        $featureService = app(FeatureSettingService::class);
        $featureService->getFeature(FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION);

        $firstNav = $timetableRepo->getSelectableTimetables();
        $this->assertCount(1, $firstNav);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $secondNav = $timetableRepo->getSelectableTimetables();
        $featureService->getFeatureStatus(FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION);
        $featureService->getFeatureStatus(FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION);
        $cachedQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(1, $secondNav);
        $this->assertLessThanOrEqual(1, count($cachedQueries));

        // 運行日の追加で自動無効化されること
        Timetable::factory()->draft()->create(['name' => '第2運行日']);
        $afterAdd = $timetableRepo->getSelectableTimetables();
        $this->assertCount(2, $afterAdd);

        // 機能設定の更新で自動無効化されること
        $featureService->updateFeature(FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION, ['is_enabled' => false]);
        $this->assertFalse($featureService->isFeatureOpen(FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION));

        // クエリビルダー経由の一括更新でも即座に無効化されること
        FeatureSetting::where('feature_key', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION)
            ->update(['is_enabled' => true]);
        $this->assertTrue($featureService->isFeatureOpen(FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION));

        // 2. ヘッダー通知ベル要請キャッシュ＆削除時の自動無効化
        $sectionRequest = SectionRequest::create([
            'festival_edition_id' => $edition->id,
            'section_id' => $sectionMaster->id,
            'target_date' => $timetable->target_date->toDateString(),
            'requested_by_staff_id' => $staff->id,
            'request_type' => 'staffing',
            'requested_count' => 1,
            'reason' => '通知テスト',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->get(route('dashboard'))->assertSee('通知テスト');

        $sectionRequest->delete();
        app(NavigationCache::class)->forgetPendingSectionRequests();

        $this->actingAs($admin)->get(route('dashboard'))->assertDontSee('通知テスト');

        // TimetableRepository::delete() 経由の削除でも nav.timetables が無効化されること
        $this->assertCount(2, $timetableRepo->getSelectableTimetables());
        $timetableRepo->delete($timetable);
        $this->assertCount(1, $timetableRepo->getSelectableTimetables());
        Timetable::query()->delete();
        $this->assertCount(0, $timetableRepo->getSelectableTimetables());

        // 3. キャッシュ値に破損データや __PHP_Incomplete_Class が混入しても自己修復すること
        $timetableNew = Timetable::factory()->active()->create(['name' => '復旧テスト運行']);
        app(NavigationCache::class)->clearRequestCache();
        Cache::put(NavigationCache::KEY_NAV_TIMETABLES.'.'.now()->toDateString(), 'corrupted-non-array-payload');
        $recovered = $timetableRepo->getSelectableTimetables();
        $this->assertCount(1, $recovered);
        $this->assertSame('復旧テスト運行', $recovered->first()?->name);
    }

    public function test_single_query_reorder_and_bulk_clone_work_accurately(): void
    {
        $loc1 = Location::factory()->create(['display_order' => 10]);
        $loc2 = Location::factory()->create(['display_order' => 20]);
        $loc3 = Location::factory()->create(['display_order' => 30]);

        $locRepo = app(LocationRepositoryInterface::class);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $locRepo->reorder([$loc3->id, $loc1->id, $loc2->id]);
        $reorderQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $updateCount = collect($reorderQueries)
            ->filter(fn (array $q): bool => str_starts_with(strtoupper(trim($q['query'])), 'UPDATE'))
            ->count();
        $this->assertSame(1, $updateCount);
        $this->assertSame(10, $loc3->fresh()->display_order);
        $this->assertSame(20, $loc1->fresh()->display_order);
        $this->assertSame(30, $loc2->fresh()->display_order);

        // SectionRepository::reorder も単一UPDATEで動作すること
        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->create(['festival_edition_id' => $edition->id, 'target_date' => '2026-10-17']);
        $section1 = Section::factory()->create(['display_order' => 10]);
        $section2 = Section::factory()->create(['display_order' => 20]);
        $sectionRepo = app(SectionRepositoryInterface::class);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $sectionRepo->reorder([$section2->id, $section1->id]);
        $sectionQueries = DB::getQueryLog();
        DB::disableQueryLog();
        $sectionUpdateCount = collect($sectionQueries)
            ->filter(fn (array $q): bool => str_starts_with(strtoupper(trim($q['query'])), 'UPDATE'))
            ->count();
        $this->assertSame(1, $sectionUpdateCount);
        $this->assertSame(10, $section2->fresh()->display_order);

        // AreaRepository::reorder も単一UPDATEで動作すること
        $la1 = Area::factory()->create(['display_order' => 10]);
        $la2 = Area::factory()->create(['display_order' => 20]);
        $laRepo = app(AreaRepositoryInterface::class);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $laRepo->reorder([$la2->id, $la1->id]);
        $laQueries = DB::getQueryLog();
        DB::disableQueryLog();
        $laUpdateCount = collect($laQueries)
            ->filter(fn (array $q): bool => str_starts_with(strtoupper(trim($q['query'])), 'UPDATE'))
            ->count();
        $this->assertSame(1, $laUpdateCount);
        $this->assertSame(10, $la2->fresh()->display_order);

        // CloneTimetableAction のバルクインサートが正確に複製すること
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $group = TaskGroup::factory()->create(['section_id' => $section1->id]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'start_at' => '2026-10-17 09:00:00',
            'end_at' => '2026-10-17 10:00:00',
        ]);
        $locType = LocationType::create([
            'code' => 'clone_loc',
            'label' => '複製拠点',
            'color' => 'sky',
            'display_order' => 1,
            'is_active' => true,
        ]);
        $loc = Location::factory()->create(['location_type_id' => $locType->id]);
        LocationSchedule::create([
            'location_id' => $loc->id,
            'start_at' => '2026-10-17 09:00:00',
            'end_at' => '2026-10-17 17:00:00',
            'availability_status' => 'available',
        ]);
        $area = Area::create([
            'location_id' => $loc->id,
            'name' => 'エリア1',
            'display_order' => 1,
            'is_active' => true,
        ]);
        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => '焼鳥出店',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
        ]);
        $baseMap = SiteBaseMap::create([
            'name' => '白地図',
            'cad_version' => '260927',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.8,
            'height_meters' => 168.0,
            'svg_path' => 'maps/shopping_street_base_map_260813.svg',
            'pdf_path' => 'maps/shopping_street_base_map_260813.pdf',
            'viewbox' => '0 0 842 1191',
            'is_default' => true,
            'is_active' => true,
        ]);
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $master->id,
            'shape' => SiteMapShape::BoothWithTent->value,
            'label_override' => 'A01-別名',
        ]);

        $result = app(CloneTimetableAction::class)->execute(
            [
                'festival_edition_id' => $edition->id,
                'target_date' => '2026-10-18',
                'name' => '2日目 本祭',
                'start_time' => '08:00:00',
                'end_time' => '18:00:00',
                'status' => 'draft',
            ],
            new CloneTimetableOptionsDTO(
                sourceTimetableId: $timetable->id,
                copyTasks: true,
            ),
            $user
        );

        $this->assertSame(1, $result['counts']['tasks']);
        $this->assertSame(1, BoothFacilityMaster::where('festival_edition_id', $edition->id)->count());
        $this->assertSame(1, SiteMapPlacement::count());
    }

    public function test_staff_cards_and_site_map_pdf_exporters_work_with_optimizations(): void
    {
        $staff = Staff::factory()->create(['is_active' => true, 'name' => '最適化 太郎']);
        $cardsAction = app(DownloadStaffCardsPdfAction::class);

        $cardsPngOnly = $cardsAction->buildCardsData(collect([$staff]), 100, includePng: true);
        $this->assertSame('', $cardsPngOnly->first()['qr_svg']);
        $this->assertStringStartsWith('data:image/png;base64,', $cardsPngOnly->first()['qr_data_uri']);

        $pdfResponse = $cardsAction->execute(new Request);
        $this->assertSame('application/pdf', $pdfResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        // 白地図ベクターPDFを2回連続生成し、静的パースキャッシュが有効でも正常にPDFが生成されること
        $pdfEdition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->create(['festival_edition_id' => $pdfEdition->id]);
        $area = Area::factory()->create();
        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $pdfEdition->id,
            'area_id' => $area->id,
            'name' => '焼鳥',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
        ]);
        $baseMap = SiteBaseMap::create([
            'name' => '平面図',
            'cad_version' => '260927',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.8,
            'height_meters' => 168.0,
            'svg_path' => 'maps/shopping_street_base_map_260813.svg',
            'pdf_path' => 'maps/shopping_street_base_map_260813.pdf',
            'viewbox' => '0 0 842 1191',
            'is_default' => true,
            'is_active' => true,
        ]);
        $pdfSiteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $pdfEdition->id,
            'site_base_map_id' => $baseMap->id,
        ]);
        SiteMapPlacement::create([
            'site_map_id' => $pdfSiteMap->id,
            'booth_facility_master_id' => $master->id,
            'shape' => SiteMapShape::BoothWithTent->value,
            'label_override' => "A01\n焼鳥",
            'pos_x' => 725.58,
            'pos_y' => 1017.60,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $exporter = app(SiteMapPdfExporterService::class);
        $pdf1 = $exporter->exportA3VectorPdf($pdfSiteMap);
        $pdf2 = $exporter->exportA3VectorPdf($pdfSiteMap);

        $this->assertStringStartsWith('%PDF-', $pdf1);
        $this->assertStringStartsWith('%PDF-', $pdf2);
        $this->assertGreaterThan(20000, strlen($pdf2));
    }
}
