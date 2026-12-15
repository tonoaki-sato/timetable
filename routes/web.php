<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BoothFacilityMasterController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\EquipmentCsvController;
use App\Http\Controllers\EquipmentRequirementController;
use App\Http\Controllers\FeatureSettingController;
use App\Http\Controllers\FestivalEditionController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\GozaApplicationController;
use App\Http\Controllers\GozaApplicationImportController;
use App\Http\Controllers\GozaCheckinController;
use App\Http\Controllers\GozaEquipmentSummaryController;
use App\Http\Controllers\GozaIncidentController;
use App\Http\Controllers\GozaPricingController;
use App\Http\Controllers\GozaReportController;
use App\Http\Controllers\GozaSettlementController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LaneController;
use App\Http\Controllers\LanePrintController;
use App\Http\Controllers\LaneRequestController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\LocationTypeController;
use App\Http\Controllers\LogisticsLookupController;
use App\Http\Controllers\LogisticsOperationController;
use App\Http\Controllers\LogisticsRentalController;
use App\Http\Controllers\LogisticsTimelineController;
use App\Http\Controllers\ManualController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PresentationController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SiteBaseMapController;
use App\Http\Controllers\SiteMapBoothPlacementController;
use App\Http\Controllers\SiteMapConeObjectController;
use App\Http\Controllers\SiteMapController;
use App\Http\Controllers\SiteMapLogisticsObjectController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffCsvController;
use App\Http\Controllers\StaffJoinController;
use App\Http\Controllers\StaffPrintController;
use App\Http\Controllers\StaffShiftController;
use App\Http\Controllers\TimetableAssignmentWorkspaceController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\TimetableLaneController;
use App\Http\Controllers\TimetableMatrixController;
use App\Http\Controllers\TimetablePrintController;
use App\Http\Controllers\TimetableTaskController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VendorCsvController;
use App\Http\Controllers\VendorEvaluationController;
use App\Http\Controllers\VendorRelationController;
use App\Http\Controllers\VisitorMapCategoryController;
use App\Http\Controllers\VisitorMapController;
use App\Http\Controllers\VisitorMapEditorApiController;
use App\Http\Controllers\VisitorMapFacilityController;
use App\Http\Controllers\VisitorMapSpotController;
use App\Http\Controllers\WorkspaceContextController;
use Illuminate\Support\Facades\Route;

// 1. トップページ
Route::get('/', HomeController::class)->name('home');

// 2. スタッフセルフ登録ルート (未ログインでアクセス可)
Route::get('/join', [StaffJoinController::class, 'create'])->name('staff.join');
Route::post('/join', [StaffJoinController::class, 'store'])->name('staff.join.store')->middleware('throttle:10,1');
Route::get('/join/completed', [StaffJoinController::class, 'completed'])->name('staff.join.completed');

// 3. 現場マイタイムテーブル閲覧 & 動態操作・班長要請ルート (トークン認証)
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/my/shift/{token}', [StaffShiftController::class, 'show'])->name('staff.myshift');
    Route::get('/my/shift/{token}/ics', [StaffShiftController::class, 'exportIcs'])->name('staff.myshift.ics');
    Route::get('/my/shift/{token}/timetable-lanes/{timetableLane}/roll-call-pdf', [StaffShiftController::class, 'downloadRollCallPdf'])->name('staff.myshift.roll-call-pdf');
    Route::post('/my/shift/{token}/timetable-lanes/{timetableLane}/requests', [StaffShiftController::class, 'storeLaneRequest'])->name('staff.myshift.lane-requests.store');
});

// 5. 認証ルート (未ログイン時のみアクセス可)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});

// 3. ログアウトルート (ログイン時のみ)
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// 4. 認証必須ルート (ログイン時のみ)
Route::middleware('auth')->group(function () {
    // グローバルワークスペースコンテキスト切替（回次・運行日・準備/当日モード）
    Route::post('/workspace-context', [WorkspaceContextController::class, 'update'])->name('workspace-context.update');

    // 本部ダッシュボード
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/realtime', [DashboardController::class, 'realtime'])->name('dashboard.realtime');

    // グローバル横断クイック検索API
    Route::get('/search/quick', GlobalSearchController::class)->middleware('throttle:60,1')->name('search.quick');

    // 総合イベントカレンダー
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');

    // ユーザー管理リソースルート
    Route::resource('users', UserController::class)->except(['create', 'show', 'edit']);

    // スケジュール管理リソースルート
    Route::get('schedules/pdf', [ScheduleController::class, 'pdf'])->name('schedules.pdf');
    Route::get('schedules/ics', [ScheduleController::class, 'exportAllIcs'])->name('schedules.ics.all');
    Route::get('schedules/{schedule}/ics', [ScheduleController::class, 'exportIcs'])->name('schedules.ics');
    Route::resource('schedules', ScheduleController::class)->except(['create', 'show', 'edit']);

    // 現場スタッフ（ボランティア）管理・印刷・CSVルート
    Route::get('staff/export-csv', [StaffCsvController::class, 'export'])->name('staff.export-csv');
    Route::get('staff/print-cards', [StaffPrintController::class, 'printCards'])->name('staff.print-cards');
    Route::get('staff/{staff}/print-card', [StaffPrintController::class, 'printSingleCard'])->name('staff.print-card');
    Route::get('staff/pdf', [StaffController::class, 'pdf'])->name('staff.pdf');
    Route::get('staff/{staff}/qr', [StaffController::class, 'qr'])->name('staff.qr');
    Route::post('staff/{staff}/regenerate-token', [StaffController::class, 'regenerateToken'])->name('staff.regenerate-token');
    Route::resource('staff', StaffController::class)->except(['create', 'show', 'edit']);

    // 組織管理 (Organization Management)
    Route::post('organizations/reorder', [OrganizationController::class, 'reorder'])->name('organizations.reorder');
    Route::get('organizations/print', [OrganizationController::class, 'print'])->name('organizations.print');
    Route::get('organizations/staff-list-pdf', [OrganizationController::class, 'staffListPdf'])->name('organizations.staff-list-pdf');
    Route::resource('organizations', OrganizationController::class)->except(['create']);

    // 汎用機能オン・オフ＆日時設定ルート
    Route::put('features/{featureKey}', [FeatureSettingController::class, 'update'])->name('feature-settings.update');
    Route::patch('features/{featureKey}/toggle', [FeatureSettingController::class, 'toggle'])->name('feature-settings.toggle');

    // タイムテーブル基本運行日リソースルート & 帳票印刷 & 班別配置・応援派遣
    Route::get('/assignments', [TimetableAssignmentWorkspaceController::class, 'redirect'])->name('assignments.index');
    Route::get('timetables/{timetable}/assignments', [TimetableAssignmentWorkspaceController::class, 'index'])->name('timetables.assignments');
    Route::post('timetables/{timetable}/assignments/fixed-staff', [TimetableAssignmentWorkspaceController::class, 'attachFixedStaff'])->name('timetables.assignments.fixed-staff.store');
    Route::delete('timetables/{timetable}/assignments/fixed-staff/{timetableLane}/{staff}', [TimetableAssignmentWorkspaceController::class, 'detachFixedStaff'])->name('timetables.assignments.fixed-staff.destroy');
    Route::post('timetables/{timetable}/assignments/dispatches', [TimetableAssignmentWorkspaceController::class, 'storeDispatch'])->name('timetables.assignments.dispatches.store');
    Route::patch('timetables/{timetable}/assignments/dispatches/{dispatch}/return', [TimetableAssignmentWorkspaceController::class, 'returnDispatch'])->name('timetables.assignments.dispatches.return');
    Route::get('timetables/{timetable}/print-assignments', [TimetablePrintController::class, 'printAssignments'])->name('timetables.print-assignments');
    Route::get('timetables/{timetable}/print-roll-call', [TimetablePrintController::class, 'printRollCall'])->name('timetables.print-roll-call');
    Route::get('timetables/{timetable}/lanes/{timetableLane}/print-roll-call', [TimetablePrintController::class, 'printLaneRollCall'])->name('timetables.lanes.print-roll-call');
    Route::get('timetables/{timetable}/print-matrix', [TimetablePrintController::class, 'printMatrix'])->name('timetables.print-matrix');
    Route::get('timetables/{timetable}/tasks', [TimetableTaskController::class, 'indexByTimetable'])->name('timetables.tasks.index');
    Route::resource('timetables', TimetableController::class)->except(['create', 'edit']);

    // 担当班マスター管理 (Lane Master)
    Route::post('lanes/reorder', [LaneController::class, 'reorder'])->name('lanes.reorder');
    Route::resource('lanes', LaneController::class)->except(['create', 'show', 'edit']);

    // 運行日別担当班編成管理 (Timetable Lanes)
    Route::get('/timetable-lanes', [TimetableLaneController::class, 'redirect'])->name('timetable-lanes.index');
    Route::scopeBindings()->group(function () {
        Route::get('timetables/{timetable}/lanes', [TimetableLaneController::class, 'index'])->name('timetables.lanes.index');
        Route::get('timetables/{timetable}/lanes/print', [LanePrintController::class, 'print'])->name('timetables.lanes.print');
        Route::post('timetables/{timetable}/lanes', [TimetableLaneController::class, 'store'])->name('timetables.lanes.store');
        Route::post('timetables/{timetable}/lanes/bulk-store', [TimetableLaneController::class, 'bulkStore'])->name('timetables.lanes.bulk-store');
        Route::post('timetables/{timetable}/lanes/reorder', [TimetableLaneController::class, 'reorder'])->name('timetables.lanes.reorder');
        Route::put('timetables/{timetable}/lanes/{timetableLane}', [TimetableLaneController::class, 'update'])->name('timetables.lanes.update');
        Route::delete('timetables/{timetable}/lanes/{timetableLane}', [TimetableLaneController::class, 'destroy'])->name('timetables.lanes.destroy');
    });
    Route::patch('lane-requests/{laneRequest}/status', [LaneRequestController::class, 'updateStatus'])->name('lane-requests.update-status');

    // 作業タスクリソースルート（モーダルによる登録・更新対応）
    Route::post('timetable-tasks/common', [TimetableTaskController::class, 'storeCommon'])->name('timetable-tasks.common.store');
    Route::resource('timetable-tasks', TimetableTaskController::class)
        ->parameters(['timetable-tasks' => 'task'])
        ->only(['index', 'store', 'update', 'destroy']);

    // 自身のプロフィールへのショートカット
    Route::get('/profile', [UserController::class, 'profile'])->name('profile');

    // システム操作マニュアル
    Route::get('/manual', [ManualController::class, 'index'])->name('manual.index');

    // 幹事会向けプレゼンテーションスライド
    Route::get('/presentation', [PresentationController::class, 'index'])->name('presentation.index');

    // タイムテーブル全体運行マトリクスビュー
    Route::get('/timetable', [TimetableMatrixController::class, 'index'])->name('timetable.index');

    // 1. 資機材・備品管理 (Equipment Management & Annual Requirement Summary)
    Route::get('equipments/requirements', [EquipmentRequirementController::class, 'index'])->name('equipments.requirements.index');
    Route::post('equipments/requirements/bulk-save', [EquipmentRequirementController::class, 'bulkSave'])->name('equipments.requirements.bulk-save');
    Route::post('equipments/requirements/sync-auto', [EquipmentRequirementController::class, 'syncAuto'])->name('equipments.requirements.sync-auto');
    Route::post('equipments/requirements/clone-edition', [EquipmentRequirementController::class, 'cloneFromEdition'])->name('equipments.requirements.clone-edition');
    Route::get('equipments/requirements/export-csv', [EquipmentRequirementController::class, 'exportCsv'])->name('equipments.requirements.export-csv');
    Route::get('equipments/requirements/export-pdf', [EquipmentRequirementController::class, 'exportPdf'])->name('equipments.requirements.export-pdf');
    Route::get('equipments/export-csv', [EquipmentCsvController::class, 'export'])->name('equipments.export-csv');
    Route::post('equipments/import-csv', [EquipmentCsvController::class, 'import'])->name('equipments.import-csv');
    Route::resource('equipments', EquipmentController::class)->except(['create', 'show', 'edit']);

    // 搬入出計画・タイムライン・逆引き・PDF (Logistics)
    Route::prefix('logistics')->name('logistics.')->group(function () {
        Route::get('/', [LogisticsOperationController::class, 'index'])->name('index');
        Route::get('/timeline', [LogisticsTimelineController::class, 'index'])->name('timeline');
        Route::get('/lookup', [LogisticsLookupController::class, 'index'])->name('lookup');
        Route::get('/print', [LogisticsOperationController::class, 'print'])->name('print');
        Route::post('/clone-edition', [LogisticsOperationController::class, 'cloneFromEdition'])->name('clone-edition');
        Route::post('/generate-standard', [LogisticsOperationController::class, 'generateStandard'])->name('generate-standard');

        Route::post('/operations', [LogisticsOperationController::class, 'store'])->name('operations.store');
        Route::put('/operations/{operation}', [LogisticsOperationController::class, 'update'])->name('operations.update');
        Route::patch('/operations/{operation}/status', [LogisticsOperationController::class, 'updateStatus'])->name('operations.update-status');
        Route::post('/operations/{operation}/check-all', [LogisticsOperationController::class, 'checkAllItems'])->name('operations.check-all');
        Route::delete('/operations/{operation}', [LogisticsOperationController::class, 'destroy'])->name('operations.destroy');

        Route::patch('/operations/{operation}/items/{item}/toggle', [LogisticsOperationController::class, 'toggleItemCheck'])
            ->scopeBindings()
            ->name('operations.items.toggle');

        // レンタル資機材 数量・レンタル料管理
        Route::prefix('rentals')->name('rentals.')->group(function () {
            Route::get('/', [LogisticsRentalController::class, 'index'])->name('index');
            Route::put('/order', [LogisticsRentalController::class, 'updateOrder'])->name('order.update');
            Route::post('/initialize', [LogisticsRentalController::class, 'initializeMaster'])->name('initialize');
            Route::post('/lines', [LogisticsRentalController::class, 'storeLine'])->name('lines.store');
            Route::put('/lines/{line}', [LogisticsRentalController::class, 'updateLine'])->name('lines.update');
            Route::delete('/lines/{line}', [LogisticsRentalController::class, 'destroyLine'])->name('lines.destroy');
            Route::post('/lines/bulk-save', [LogisticsRentalController::class, 'bulkSaveLines'])->name('lines.bulk-save');
            Route::post('/sync-goza', [LogisticsRentalController::class, 'syncGoza'])->name('sync-goza');
            Route::post('/apply-master-prices', [LogisticsRentalController::class, 'applyMasterPrices'])->name('apply-master-prices');
            Route::post('/clone-edition', [LogisticsRentalController::class, 'cloneFromEdition'])->name('clone-edition');
            Route::get('/export-csv', [LogisticsRentalController::class, 'exportCsv'])->name('export-csv');
            Route::get('/export-pdf', [LogisticsRentalController::class, 'exportPdf'])->name('export-pdf');
        });
    });

    // 拠点マスター管理 (Locations)
    Route::post('locations/reorder', [LocationController::class, 'reorder'])->name('locations.reorder');
    Route::resource('locations', LocationController::class)->except(['create', 'show', 'edit']);

    Route::scopeBindings()->group(function () {
        // ブース・設備マスター台帳 (Booth & Facility Masters)
        Route::get('timetables/{timetable}/booth-facility-masters', [BoothFacilityMasterController::class, 'index'])->name('timetables.booth-facility-masters.index');
        Route::post('timetables/{timetable}/booth-facility-masters', [BoothFacilityMasterController::class, 'store'])->name('timetables.booth-facility-masters.store');
        Route::put('timetables/{timetable}/booth-facility-masters/{boothFacilityMaster}', [BoothFacilityMasterController::class, 'update'])->name('timetables.booth-facility-masters.update');
        Route::delete('timetables/{timetable}/booth-facility-masters/{boothFacilityMaster}', [BoothFacilityMasterController::class, 'destroy'])->name('timetables.booth-facility-masters.destroy');
        Route::post('timetables/{timetable}/booth-facility-masters/copy-from', [BoothFacilityMasterController::class, 'copyFrom'])->name('timetables.booth-facility-masters.copy-from');

        // ござ市 当日受付・設営巡回・インシデント記録 (Goza Day Operations)
        Route::get('timetables/{timetable}/goza/checkin', [GozaCheckinController::class, 'index'])->name('timetables.goza.checkin.index');
        Route::post('timetables/{timetable}/goza/checkin/{application}', [GozaCheckinController::class, 'update'])->name('timetables.goza.checkin.update')->withoutScopedBindings();
        Route::post('timetables/{timetable}/goza/checkin/{application}/handovers', [GozaCheckinController::class, 'updateHandovers'])->name('timetables.goza.checkin.handovers')->withoutScopedBindings();
        Route::get('timetables/{timetable}/goza/setup-patrol', [GozaCheckinController::class, 'setupPatrol'])->name('timetables.goza.setup-patrol.index');
        Route::post('timetables/{timetable}/goza/setup-patrol/{application}/check', [GozaCheckinController::class, 'updateSetupCheck'])->name('timetables.goza.setup-patrol.check')->withoutScopedBindings();
        Route::get('timetables/{timetable}/goza/incidents', [GozaIncidentController::class, 'index'])->name('timetables.goza.incidents.index');
        Route::post('timetables/{timetable}/goza/incidents', [GozaIncidentController::class, 'store'])->name('timetables.goza.incidents.store');
        Route::delete('timetables/{timetable}/goza/incidents/{gozaIncident}', [GozaIncidentController::class, 'destroy'])->name('timetables.goza.incidents.destroy');

        // ござ市 各種帳票出力 (Goza Reports: Permits, Health Center, Reception Ledger)
        Route::get('timetables/{timetable}/goza/reports/permits-pdf', [GozaReportController::class, 'permitsPdf'])->name('timetables.goza.reports.permits-pdf');
        Route::get('timetables/{timetable}/goza/reports/health-center-pdf', [GozaReportController::class, 'healthCenterPdf'])->name('timetables.goza.reports.health-center-pdf');
        Route::get('timetables/{timetable}/goza/reports/reception-ledger-pdf', [GozaReportController::class, 'receptionLedgerPdf'])->name('timetables.goza.reports.reception-ledger-pdf');
        Route::get('timetables/{timetable}/goza/reports/reception-ledger-csv', [GozaReportController::class, 'receptionLedgerCsv'])->name('timetables.goza.reports.reception-ledger-csv');
    });

    // 統合白地図（開催年次別・複数図面管理・エディタ・動的A3 PDF出力）
    Route::prefix('site-maps')->name('site-maps.')->group(function () {
        Route::get('/', [SiteMapController::class, 'index'])->name('index');
        Route::post('/', [SiteMapController::class, 'store'])->name('store');
        Route::delete('/{siteMap}', [SiteMapController::class, 'destroy'])->name('destroy');
        Route::get('/{siteMap}/editor', [SiteMapController::class, 'editor'])->name('editor');
        Route::get('/{siteMap}/preview-data', [SiteMapController::class, 'previewData'])->name('preview-data');
        Route::get('/{siteMap}/pdf', [SiteMapController::class, 'pdf'])->name('pdf');

        Route::scopeBindings()->group(function () {
            // 1. ブース・設備配置図 リアルタイムAPI
            Route::get('/{siteMap}/booth-placements', [SiteMapBoothPlacementController::class, 'index'])->name('booth-placements.index');
            Route::post('/{siteMap}/booth-placements', [SiteMapBoothPlacementController::class, 'store'])->name('booth-placements.store');
            Route::put('/{siteMap}/booth-placements-bulk', [SiteMapBoothPlacementController::class, 'bulkUpdate'])->name('booth-placements.bulk-update');
            Route::put('/{siteMap}/booth-placements/{placement}', [SiteMapBoothPlacementController::class, 'update'])->name('booth-placements.update');
            Route::delete('/{siteMap}/booth-placements/{placement}', [SiteMapBoothPlacementController::class, 'destroy'])->name('booth-placements.destroy');
            Route::post('/{siteMap}/booth-placements/clear', [SiteMapBoothPlacementController::class, 'clear'])->name('booth-placements.clear');

            // 2. カラーコーン配置図 リアルタイムAPI
            Route::get('/{siteMap}/cone-data', [SiteMapConeObjectController::class, 'data'])->name('cone.data');
            Route::post('/{siteMap}/cone-clear', [SiteMapConeObjectController::class, 'clear'])->name('cone.clear');
            Route::post('/{siteMap}/cones', [SiteMapConeObjectController::class, 'storeCone'])->name('cones.store');
            Route::put('/{siteMap}/cones-bulk', [SiteMapConeObjectController::class, 'bulkUpdateCones'])->name('cones.bulk-update');
            Route::put('/{siteMap}/cones/{coneMapCone}', [SiteMapConeObjectController::class, 'updateCone'])->name('cones.update');
            Route::delete('/{siteMap}/cones/{coneMapCone}', [SiteMapConeObjectController::class, 'destroyCone'])->name('cones.destroy');
            Route::post('/{siteMap}/cone-lines', [SiteMapConeObjectController::class, 'storeConeLine'])->name('cone-lines.store');
            Route::post('/{siteMap}/cone-bars', [SiteMapConeObjectController::class, 'storeBar'])->name('cone-bars.store');
            Route::put('/{siteMap}/cone-bars/{coneMapBar}', [SiteMapConeObjectController::class, 'updateBar'])->name('cone-bars.update');
            Route::delete('/{siteMap}/cone-bars/{coneMapBar}', [SiteMapConeObjectController::class, 'destroyBar'])->name('cone-bars.destroy');
            Route::post('/{siteMap}/cone-barricades', [SiteMapConeObjectController::class, 'storeBarricade'])->name('cone-barricades.store');
            Route::put('/{siteMap}/cone-barricades-bulk', [SiteMapConeObjectController::class, 'bulkUpdateBarricades'])->name('cone-barricades.bulk-update');
            Route::put('/{siteMap}/cone-barricades/{coneMapBarricade}', [SiteMapConeObjectController::class, 'updateBarricade'])->name('cone-barricades.update');
            Route::delete('/{siteMap}/cone-barricades/{coneMapBarricade}', [SiteMapConeObjectController::class, 'destroyBarricade'])->name('cone-barricades.destroy');
            Route::post('/{siteMap}/cone-callouts', [SiteMapConeObjectController::class, 'storeCallout'])->name('cone-callouts.store');
            Route::put('/{siteMap}/cone-callouts/{coneMapCallout}', [SiteMapConeObjectController::class, 'updateCallout'])->name('cone-callouts.update');
            Route::delete('/{siteMap}/cone-callouts/{coneMapCallout}', [SiteMapConeObjectController::class, 'destroyCallout'])->name('cone-callouts.destroy');

            // 3. 搬入・搬出経路図 リアルタイムAPI
            Route::get('/{siteMap}/logistics-data', [SiteMapLogisticsObjectController::class, 'data'])->name('logistics.data');
            Route::post('/{siteMap}/logistics-clear', [SiteMapLogisticsObjectController::class, 'clear'])->name('logistics.clear');
            Route::post('/{siteMap}/logistics-routes', [SiteMapLogisticsObjectController::class, 'storeRoute'])->name('logistics-routes.store');
            Route::post('/{siteMap}/logistics-routes/reorder', [SiteMapLogisticsObjectController::class, 'reorderRoutes'])->name('logistics-routes.reorder');
            Route::put('/{siteMap}/logistics-routes/{logisticsRoute}', [SiteMapLogisticsObjectController::class, 'updateRoute'])->name('logistics-routes.update');
            Route::delete('/{siteMap}/logistics-routes/{logisticsRoute}', [SiteMapLogisticsObjectController::class, 'destroyRoute'])->name('logistics-routes.destroy');
            Route::put('/{siteMap}/logistics-routes/{logisticsRoute}/equipments', [SiteMapLogisticsObjectController::class, 'syncRouteEquipments'])->name('logistics-routes.equipments.sync');
            Route::post('/{siteMap}/logistics-points', [SiteMapLogisticsObjectController::class, 'storePoint'])->name('logistics-points.store');
            Route::put('/{siteMap}/logistics-points/{logisticsPoint}', [SiteMapLogisticsObjectController::class, 'updatePoint'])->name('logistics-points.update');
            Route::delete('/{siteMap}/logistics-points/{logisticsPoint}', [SiteMapLogisticsObjectController::class, 'destroyPoint'])->name('logistics-points.destroy');
            Route::post('/{siteMap}/logistics-callouts', [SiteMapLogisticsObjectController::class, 'storeCallout'])->name('logistics-callouts.store');
            Route::put('/{siteMap}/logistics-callouts/{logisticsCallout}', [SiteMapLogisticsObjectController::class, 'updateCallout'])->name('logistics-callouts.update');
            Route::delete('/{siteMap}/logistics-callouts/{logisticsCallout}', [SiteMapLogisticsObjectController::class, 'destroyCallout'])->name('logistics-callouts.destroy');
        });
    });

    // 出展・出店者マスター管理 (Vendors + 評価履歴 + 相性・配置関係)
    Route::get('vendors/export-csv', [VendorCsvController::class, 'export'])->name('vendors.export-csv');
    Route::post('vendors/import-csv', [VendorCsvController::class, 'import'])->name('vendors.import-csv');
    Route::resource('vendors', VendorController::class)->except(['create', 'show', 'edit']);
    Route::post('vendors/{vendor}/evaluations', [VendorEvaluationController::class, 'store'])->name('vendors.evaluations.store');
    Route::delete('vendors/{vendor}/evaluations/{evaluation}', [VendorEvaluationController::class, 'destroy'])->name('vendors.evaluations.destroy');
    Route::post('vendors/{vendor}/relations', [VendorRelationController::class, 'store'])->name('vendors.relations.store');
    Route::delete('vendors/{vendor}/relations/{relation}', [VendorRelationController::class, 'destroy'])->name('vendors.relations.destroy');

    // 開催回次管理 (Festival Editions)
    Route::resource('festival-editions', FestivalEditionController::class)->except(['create', 'show', 'edit']);

    // ござ市 随時改定料金・貸出単価マスター管理 (Goza Pricing)
    Route::prefix('goza/pricing')->name('goza.pricing.')->group(function () {
        Route::get('/', [GozaPricingController::class, 'index'])->name('index');
        Route::put('fees/{feeMaster}', [GozaPricingController::class, 'updateFeeMaster'])->name('fees.update');
        Route::post('rentals', [GozaPricingController::class, 'storeRentalItem'])->name('rentals.store');
        Route::put('rentals/{rentalItem}', [GozaPricingController::class, 'updateRentalItem'])->name('rentals.update');
        Route::delete('rentals/{rentalItem}', [GozaPricingController::class, 'destroyRentalItem'])->name('rentals.destroy');
        Route::put('settings/{setting}', [GozaPricingController::class, 'updatePricingSetting'])->name('settings.update');
    });

    // ござ市 申込台帳・28項目CSV取込・審査・通知 (Goza Applications)
    Route::prefix('goza/applications')->name('goza.applications.')->group(function () {
        Route::get('import', [GozaApplicationImportController::class, 'index'])->name('import');
        Route::post('import/preview', [GozaApplicationImportController::class, 'preview'])->name('import.preview');
        Route::post('import/commit', [GozaApplicationImportController::class, 'commit'])->name('import.commit');
        Route::get('/', [GozaApplicationController::class, 'index'])->name('index');
        Route::post('/', [GozaApplicationController::class, 'store'])->name('store');
        Route::patch('bulk-review', [GozaApplicationController::class, 'bulkReview'])->name('bulk-review');
        Route::put('{application}', [GozaApplicationController::class, 'update'])->name('update');
        Route::patch('{application}/review', [GozaApplicationController::class, 'review'])->name('review');
        Route::delete('{application}', [GozaApplicationController::class, 'destroy'])->name('destroy');
    });

    // ござ市 貸出備品確定集計・レンタル発注・搬出入連携 (Goza Equipment Summary)
    Route::prefix('goza/equipments')->name('goza.equipments.')->group(function () {
        Route::get('/', [GozaEquipmentSummaryController::class, 'index'])->name('summary');
        Route::get('rental-order/csv', [GozaEquipmentSummaryController::class, 'exportRentalOrderCsv'])->name('rental-order.csv');
        Route::get('rental-order/pdf', [GozaEquipmentSummaryController::class, 'downloadRentalOrderPdf'])->name('rental-order.pdf');
        Route::post('sync-logistics', [GozaEquipmentSummaryController::class, 'syncLogistics'])->name('sync-logistics');
    });

    // ござ市 事後収支集計・年度評価確定 (Goza Settlement & Evaluation)
    Route::prefix('goza/settlement')->name('goza.settlement.')->group(function () {
        Route::get('/', [GozaSettlementController::class, 'index'])->name('index');
        Route::get('export-csv', [GozaReportController::class, 'settlementCsv'])->name('export-csv');
        Route::post('evaluations', [GozaSettlementController::class, 'bulkSaveEvaluations'])->name('evaluations.bulk-save');
    });

    Route::resource('location-types', LocationTypeController::class)->only(['store', 'update', 'destroy']);

    // 白地図マスター管理 (Site Base Maps)
    Route::resource('site-base-maps', SiteBaseMapController::class)->except(['create', 'show', 'edit']);

    // エリアマスター管理 (Areas)
    Route::post('areas/reorder', [AreaController::class, 'reorder'])->name('areas.reorder');
    Route::resource('areas', AreaController::class)->except(['create', 'show', 'edit']);

    // 宿場まつり来場者向けマップ管理 (Visitor Maps)
    Route::prefix('visitor-maps')->name('visitor-maps.')->group(function () {
        Route::get('/', [VisitorMapController::class, 'index'])->name('index');
        Route::post('/', [VisitorMapController::class, 'store'])->name('store');
        Route::put('{visitorMap}', [VisitorMapController::class, 'update'])->name('update');
        Route::delete('{visitorMap}', [VisitorMapController::class, 'destroy'])->name('destroy');
        Route::post('{visitorMap}/clone', [VisitorMapController::class, 'clone'])->name('clone');
        Route::patch('{visitorMap}/base-map', [VisitorMapController::class, 'updateBaseMap'])->name('base-map.update');
        Route::get('{visitorMap}/editor', [VisitorMapController::class, 'editor'])->name('editor');
        Route::get('{visitorMap}/preview', [VisitorMapController::class, 'preview'])->name('preview');
        Route::get('{visitorMap}/pdf', [VisitorMapController::class, 'pdf'])->name('pdf');

        Route::get('{visitorMap}/data', [VisitorMapEditorApiController::class, 'data'])->name('data');
        Route::get('{visitorMap}/sync-preview', [VisitorMapEditorApiController::class, 'syncPreview'])->name('sync-preview');
        Route::post('{visitorMap}/sync-apply', [VisitorMapEditorApiController::class, 'syncApply'])->name('sync-apply');
        Route::post('{visitorMap}/auto-align', [VisitorMapEditorApiController::class, 'autoAlign'])->name('auto-align');
        Route::post('{visitorMap}/restore-positions', [VisitorMapEditorApiController::class, 'restorePositions'])->name('restore-positions');

        Route::post('{visitorMap}/categories', [VisitorMapCategoryController::class, 'store'])->name('categories.store');
        Route::put('{visitorMap}/categories/{category}', [VisitorMapCategoryController::class, 'update'])->name('categories.update');
        Route::delete('{visitorMap}/categories/{category}', [VisitorMapCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::post('{visitorMap}/spots', [VisitorMapSpotController::class, 'store'])->name('spots.store');
        Route::post('{visitorMap}/spots/reorder', [VisitorMapSpotController::class, 'reorder'])->name('spots.reorder');
        Route::post('{visitorMap}/spots/swap-positions', [VisitorMapSpotController::class, 'swapPositions'])->name('spots.swap-positions');
        Route::put('{visitorMap}/spots/{spot}', [VisitorMapSpotController::class, 'update'])->name('spots.update');
        Route::delete('{visitorMap}/spots/{spot}', [VisitorMapSpotController::class, 'destroy'])->name('spots.destroy');

        Route::post('{visitorMap}/facilities', [VisitorMapFacilityController::class, 'store'])->name('facilities.store');
        Route::put('{visitorMap}/facilities/{facility}', [VisitorMapFacilityController::class, 'update'])->name('facilities.update');
        Route::delete('{visitorMap}/facilities/{facility}', [VisitorMapFacilityController::class, 'destroy'])->name('facilities.destroy');
    });
});
