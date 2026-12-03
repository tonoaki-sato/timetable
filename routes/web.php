<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ConeMapController;
use App\Http\Controllers\ConeMapPlacementController;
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
use App\Http\Controllers\GozaExtinguisherController;
use App\Http\Controllers\GozaIncidentController;
use App\Http\Controllers\GozaPricingController;
use App\Http\Controllers\GozaReportController;
use App\Http\Controllers\GozaSettlementController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LaneController;
use App\Http\Controllers\LanePrintController;
use App\Http\Controllers\LaneRequestController;
use App\Http\Controllers\LaneTimelineController;
use App\Http\Controllers\LayoutAreaController;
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
use App\Http\Controllers\SiteLayoutController;
use App\Http\Controllers\SiteMapController;
use App\Http\Controllers\SiteMapIconController;
use App\Http\Controllers\SiteMapPlacementController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffCsvController;
use App\Http\Controllers\StaffJoinController;
use App\Http\Controllers\StaffPrintController;
use App\Http\Controllers\StaffShiftController;
use App\Http\Controllers\StaffTimelineController;
use App\Http\Controllers\TimetableAssignmentWorkspaceController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\TimetableLaneController;
use App\Http\Controllers\TimetableMatrixController;
use App\Http\Controllers\TimetablePrintController;
use App\Http\Controllers\TimetableTaskAssignmentController;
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

// 3. 現場マイタイムテーブル閲覧 & チェックイン & 動態操作・班長要請ルート (トークン認証)
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/my/shift/{token}', [StaffShiftController::class, 'show'])->name('staff.myshift');
    Route::get('/my/shift/{token}/ics', [StaffShiftController::class, 'exportIcs'])->name('staff.myshift.ics');
    Route::post('/my/shift/{token}/checkin', [StaffShiftController::class, 'checkIn'])->name('staff.myshift.checkin');
    Route::post('/my/shift/{token}/assignments/{assignment}/status', [StaffShiftController::class, 'updateAssignmentStatus'])->name('staff.myshift.assignment-status');
    Route::post('/my/shift/{token}/tasks/{task}/status', [StaffShiftController::class, 'updateLaneTaskStatus'])->name('staff.myshift.lane-task-status');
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
    Route::resource('users', UserController::class);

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
    Route::post('staff/{staff}/regenerate-token', [StaffController::class, 'regenerateToken'])->name('staff.regenerate-token');
    Route::resource('staff', StaffController::class);

    // 組織管理 (Organization Management)
    Route::post('organizations/reorder', [OrganizationController::class, 'reorder'])->name('organizations.reorder');
    Route::get('organizations/print', [OrganizationController::class, 'print'])->name('organizations.print');
    Route::get('organizations/staff-list-pdf', [OrganizationController::class, 'staffListPdf'])->name('organizations.staff-list-pdf');
    Route::resource('organizations', OrganizationController::class)->except(['create']);

    // 汎用機能オン・オフ＆日時設定ルート
    Route::put('features/{featureKey}', [FeatureSettingController::class, 'update'])->name('feature-settings.update');
    Route::patch('features/{featureKey}/toggle', [FeatureSettingController::class, 'toggle'])->name('feature-settings.toggle');

    // タイムテーブル基本運行日リソースルート & 帳票印刷
    Route::get('/assignments', [TimetableAssignmentWorkspaceController::class, 'redirect'])->name('assignments.index');
    Route::get('timetables/{timetable}/assignments', [TimetableAssignmentWorkspaceController::class, 'index'])->name('timetables.assignments');
    Route::get('timetables/{timetable}/print-assignments', [TimetablePrintController::class, 'printAssignments'])->name('timetables.print-assignments');
    Route::get('timetables/{timetable}/print-matrix', [TimetablePrintController::class, 'printMatrix'])->name('timetables.print-matrix');
    Route::get('/lane-timeline', [LaneTimelineController::class, 'redirect'])->name('lane-timeline.index');
    Route::get('timetables/{timetable}/lane-timeline', [LaneTimelineController::class, 'index'])->name('timetables.lane-timeline');
    Route::get('timetables/{timetable}/staff-timeline', [StaffTimelineController::class, 'index'])->name('timetables.staff-timeline');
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

    // スタッフアサイン・出欠管理
    Route::get('timetable-tasks/{task}/assign-modal-data', [TimetableTaskAssignmentController::class, 'getAssignModalData'])->name('timetable-tasks.assign-modal-data');
    Route::post('timetable-tasks/{task}/assign', [TimetableTaskAssignmentController::class, 'assignStaff'])->name('timetable-tasks.assign');
    Route::post('timetable-tasks/{task}/assign-bulk', [TimetableTaskAssignmentController::class, 'bulkAssignStaff'])->name('timetable-tasks.assign-bulk');
    Route::post('timetable-tasks/{task}/assign-lane-pool', [TimetableTaskAssignmentController::class, 'assignLanePool'])->name('timetable-tasks.assign-lane-pool');
    Route::post('timetable-tasks/{task}/swap-staff', [TimetableTaskAssignmentController::class, 'swapStaff'])->name('timetable-tasks.swap-staff');
    Route::delete('timetable-tasks/{task}/staff/{staff}', [TimetableTaskAssignmentController::class, 'removeStaff'])->name('timetable-tasks.remove-staff');
    Route::patch('timetable-tasks/{task}/assignments/{assignment}', [TimetableTaskAssignmentController::class, 'updateAttendance'])->name('timetable-tasks.update-attendance');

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
    Route::get('equipments/requirements/export-csv', [EquipmentRequirementController::class, 'exportCsv'])->name('equipments.requirements.export-csv');
    Route::get('equipments/requirements/export-pdf', [EquipmentRequirementController::class, 'exportPdf'])->name('equipments.requirements.export-pdf');
    Route::get('equipments/export-csv', [EquipmentCsvController::class, 'export'])->name('equipments.export-csv');
    Route::post('equipments/import-csv', [EquipmentCsvController::class, 'import'])->name('equipments.import-csv');
    Route::post('equipments/reorder', [EquipmentController::class, 'reorder'])->name('equipments.reorder');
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
        // 現場配置計画・一覧統合画面 (Site Layout)
        Route::get('timetables/{timetable}/layouts', [SiteLayoutController::class, 'index'])->name('timetables.layouts.index');
        Route::post('timetables/{timetable}/layouts/booths', [SiteLayoutController::class, 'storeBooth'])->name('timetables.layouts.booths.store');
        Route::put('timetables/{timetable}/layouts/booths/{item}', [SiteLayoutController::class, 'updateBooth'])->name('timetables.layouts.booths.update');
        Route::delete('timetables/{timetable}/layouts/booths/{item}', [SiteLayoutController::class, 'destroyBooth'])->name('timetables.layouts.booths.destroy');
        Route::post('timetables/{timetable}/layouts/copy-from', [SiteLayoutController::class, 'copyFrom'])->name('timetables.layouts.copy-from');

        // ござ市 消火器算定・配置制約チェック (Goza Extinguisher Allocations)
        Route::get('timetables/{timetable}/goza/extinguishers', [GozaExtinguisherController::class, 'index'])->name('timetables.goza.extinguishers.index');
        Route::post('timetables/{timetable}/goza/extinguishers/recalculate', [GozaExtinguisherController::class, 'recalculate'])->name('timetables.goza.extinguishers.recalculate');
        Route::post('timetables/{timetable}/goza/extinguishers/pair', [GozaExtinguisherController::class, 'pair'])->name('timetables.goza.extinguishers.pair');
        Route::post('timetables/{timetable}/goza/extinguishers/{gozaExtinguisherAllocation}/split', [GozaExtinguisherController::class, 'split'])->name('timetables.goza.extinguishers.split');
        Route::patch('timetables/{timetable}/goza/extinguishers/{gozaExtinguisherAllocation}', [GozaExtinguisherController::class, 'update'])->name('timetables.goza.extinguishers.update');

        // ござ市 当日受付・設営巡回・インシデント記録 (Goza Day Operations)
        Route::get('timetables/{timetable}/goza/checkin', [GozaCheckinController::class, 'index'])->name('timetables.goza.checkin.index');
        Route::post('timetables/{timetable}/goza/checkin/{application}', [GozaCheckinController::class, 'update'])->name('timetables.goza.checkin.update')->withoutScopedBindings();
        Route::post('timetables/{timetable}/goza/checkin/{application}/handovers', [GozaCheckinController::class, 'updateHandovers'])->name('timetables.goza.checkin.handovers')->withoutScopedBindings();
        Route::get('timetables/{timetable}/goza/setup-patrol', [GozaCheckinController::class, 'setupPatrol'])->name('timetables.goza.setup-patrol.index');
        Route::post('timetables/{timetable}/goza/setup-patrol/{application}/check', [GozaCheckinController::class, 'updateSetupCheck'])->name('timetables.goza.setup-patrol.check')->withoutScopedBindings();
        Route::post('timetables/{timetable}/goza/setup-patrol/extinguishers/{gozaExtinguisherAllocation}', [GozaCheckinController::class, 'updateExtinguisherDistribution'])->name('timetables.goza.setup-patrol.extinguishers');
        Route::get('timetables/{timetable}/goza/incidents', [GozaIncidentController::class, 'index'])->name('timetables.goza.incidents.index');
        Route::post('timetables/{timetable}/goza/incidents', [GozaIncidentController::class, 'store'])->name('timetables.goza.incidents.store');
        Route::delete('timetables/{timetable}/goza/incidents/{gozaIncident}', [GozaIncidentController::class, 'destroy'])->name('timetables.goza.incidents.destroy');

        // ござ市 各種帳票出力 (Goza Reports: Permits, Health Center, Fire Dept, Reception Ledger)
        Route::get('timetables/{timetable}/goza/reports/permits-pdf', [GozaReportController::class, 'permitsPdf'])->name('timetables.goza.reports.permits-pdf');
        Route::get('timetables/{timetable}/goza/reports/health-center-pdf', [GozaReportController::class, 'healthCenterPdf'])->name('timetables.goza.reports.health-center-pdf');
        Route::get('timetables/{timetable}/goza/reports/fire-department-pdf', [GozaReportController::class, 'fireDepartmentPdf'])->name('timetables.goza.reports.fire-department-pdf');
        Route::get('timetables/{timetable}/goza/reports/reception-ledger-pdf', [GozaReportController::class, 'receptionLedgerPdf'])->name('timetables.goza.reports.reception-ledger-pdf');
        Route::get('timetables/{timetable}/goza/reports/reception-ledger-csv', [GozaReportController::class, 'receptionLedgerCsv'])->name('timetables.goza.reports.reception-ledger-csv');

        // 白地図マッピングエディタ (Site Map Editor)
        Route::get('timetables/{timetable}/site-maps/editor', [SiteMapController::class, 'editor'])->name('timetables.site-maps.editor');
        Route::patch('timetables/{timetable}/site-maps/base-map', [SiteMapController::class, 'updateBaseMap'])->name('timetables.site-maps.base-map.update');
        Route::get('timetables/{timetable}/site-maps/pdf', [SiteMapController::class, 'exportPdf'])->name('timetables.site-maps.pdf');
        Route::post('timetables/{timetable}/site-maps/reset-preset', [SiteMapPlacementController::class, 'resetPreset'])->name('timetables.site-maps.reset-preset');
        Route::post('timetables/{timetable}/site-maps/clear-placements', [SiteMapPlacementController::class, 'clear'])->name('timetables.site-maps.clear-placements');
        Route::get('timetables/{timetable}/site-maps/placements', [SiteMapPlacementController::class, 'index'])->name('timetables.site-maps.placements.index');
        Route::post('timetables/{timetable}/site-maps/placements', [SiteMapPlacementController::class, 'store'])->name('timetables.site-maps.placements.store');
        Route::put('timetables/{timetable}/site-maps/placements-bulk', [SiteMapPlacementController::class, 'bulkUpdate'])->name('timetables.site-maps.placements.bulk-update');
        Route::put('timetables/{timetable}/site-maps/placements/{placement}', [SiteMapPlacementController::class, 'update'])->name('timetables.site-maps.placements.update');
        Route::delete('timetables/{timetable}/site-maps/placements/{placement}', [SiteMapPlacementController::class, 'destroy'])->name('timetables.site-maps.placements.destroy');
        Route::post('timetables/{timetable}/site-maps/icons', [SiteMapIconController::class, 'store'])->name('timetables.site-maps.icons.store');
        Route::match(['post', 'put'], 'timetables/{timetable}/site-maps/icons/{iconDefinition}', [SiteMapIconController::class, 'update'])->name('timetables.site-maps.icons.update')->withoutScopedBindings();
        Route::delete('timetables/{timetable}/site-maps/icons/{iconDefinition}', [SiteMapIconController::class, 'destroy'])->name('timetables.site-maps.icons.destroy')->withoutScopedBindings();
        Route::get('timetables/{timetable}/site-maps/icons/{iconDefinition}/usage', [SiteMapIconController::class, 'usage'])->name('timetables.site-maps.icons.usage')->withoutScopedBindings();

        // カラーコーン・バリケード配置エディタ (Cone Map Editor)
        Route::get('timetables/{timetable}/cone-maps/editor', [ConeMapController::class, 'editor'])->name('timetables.cone-maps.editor');
        Route::patch('timetables/{timetable}/cone-maps/base-map', [ConeMapController::class, 'updateBaseMap'])->name('timetables.cone-maps.base-map.update');
        Route::get('timetables/{timetable}/cone-maps/pdf', [ConeMapController::class, 'exportPdf'])->name('timetables.cone-maps.pdf');
        Route::get('timetables/{timetable}/cone-maps/data', [ConeMapPlacementController::class, 'index'])->name('timetables.cone-maps.data.index');
        Route::post('timetables/{timetable}/cone-maps/clear', [ConeMapPlacementController::class, 'clear'])->name('timetables.cone-maps.clear');
        Route::post('timetables/{timetable}/cone-maps/cones', [ConeMapPlacementController::class, 'storeCone'])->name('timetables.cone-maps.cones.store');
        Route::put('timetables/{timetable}/cone-maps/cones-bulk', [ConeMapPlacementController::class, 'bulkUpdateCones'])->name('timetables.cone-maps.cones.bulk-update');
        Route::put('timetables/{timetable}/cone-maps/cones/{coneMapCone}', [ConeMapPlacementController::class, 'updateCone'])->name('timetables.cone-maps.cones.update');
        Route::delete('timetables/{timetable}/cone-maps/cones/{coneMapCone}', [ConeMapPlacementController::class, 'destroyCone'])->name('timetables.cone-maps.cones.destroy');
        Route::post('timetables/{timetable}/cone-maps/bars', [ConeMapPlacementController::class, 'storeBar'])->name('timetables.cone-maps.bars.store');
        Route::put('timetables/{timetable}/cone-maps/bars/{coneMapBar}', [ConeMapPlacementController::class, 'updateBar'])->name('timetables.cone-maps.bars.update');
        Route::delete('timetables/{timetable}/cone-maps/bars/{coneMapBar}', [ConeMapPlacementController::class, 'destroyBar'])->name('timetables.cone-maps.bars.destroy');
        Route::post('timetables/{timetable}/cone-maps/cone-lines', [ConeMapPlacementController::class, 'storeConeLine'])->name('timetables.cone-maps.cone-lines.store');
        Route::post('timetables/{timetable}/cone-maps/barricades', [ConeMapPlacementController::class, 'storeBarricade'])->name('timetables.cone-maps.barricades.store');
        Route::put('timetables/{timetable}/cone-maps/barricades-bulk', [ConeMapPlacementController::class, 'bulkUpdateBarricades'])->name('timetables.cone-maps.barricades.bulk-update');
        Route::put('timetables/{timetable}/cone-maps/barricades/{coneMapBarricade}', [ConeMapPlacementController::class, 'updateBarricade'])->name('timetables.cone-maps.barricades.update');
        Route::delete('timetables/{timetable}/cone-maps/barricades/{coneMapBarricade}', [ConeMapPlacementController::class, 'destroyBarricade'])->name('timetables.cone-maps.barricades.destroy');
        Route::post('timetables/{timetable}/cone-maps/callouts', [ConeMapPlacementController::class, 'storeCallout'])->name('timetables.cone-maps.callouts.store');
        Route::put('timetables/{timetable}/cone-maps/callouts/{coneMapCallout}', [ConeMapPlacementController::class, 'updateCallout'])->name('timetables.cone-maps.callouts.update');
        Route::delete('timetables/{timetable}/cone-maps/callouts/{coneMapCallout}', [ConeMapPlacementController::class, 'destroyCallout'])->name('timetables.cone-maps.callouts.destroy');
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

    // 会場エリアマスター管理 (Layout Areas)
    Route::post('layout-areas/reorder', [LayoutAreaController::class, 'reorder'])->name('layout-areas.reorder');
    Route::resource('layout-areas', LayoutAreaController::class)->except(['create', 'show', 'edit']);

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
