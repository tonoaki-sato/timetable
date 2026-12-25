<?php

use App\Http\Controllers\SiteMapBoothPlacementController;
use App\Http\Controllers\SiteMapCalloutController;
use App\Http\Controllers\SiteMapConeObjectController;
use App\Http\Controllers\SiteMapController;
use App\Http\Controllers\SiteMapLogisticsObjectController;
use Illuminate\Support\Facades\Route;

Route::prefix('site-maps')->name('site-maps.')->group(function () {
    Route::get('/', [SiteMapController::class, 'index'])->name('index');
    Route::post('/', [SiteMapController::class, 'store'])->name('store');
    Route::put('/{siteMap}', [SiteMapController::class, 'update'])->name('update');
    Route::delete('/{siteMap}', [SiteMapController::class, 'destroy'])->name('destroy');
    Route::get('/{siteMap}/editor', [SiteMapController::class, 'editor'])->name('editor');
    Route::get('/{siteMap}/preview-data', [SiteMapController::class, 'previewData'])->name('preview-data');
    Route::get('/{siteMap}/pdf', [SiteMapController::class, 'pdf'])->name('pdf');

    Route::scopeBindings()->group(function () {
        // 共通 吹き出し・独立メモ API
        Route::post('/{siteMap}/callouts', [SiteMapCalloutController::class, 'store'])->name('callouts.store');
        Route::put('/{siteMap}/callouts/{callout}', [SiteMapCalloutController::class, 'update'])->name('callouts.update');
        Route::delete('/{siteMap}/callouts/{callout}', [SiteMapCalloutController::class, 'destroy'])->name('callouts.destroy');

        // 1. ブース・設備配置図 API
        Route::get('/{siteMap}/booth-placements', [SiteMapBoothPlacementController::class, 'index'])->name('booth-placements.index');
        Route::post('/{siteMap}/booth-placements', [SiteMapBoothPlacementController::class, 'store'])->name('booth-placements.store');
        Route::put('/{siteMap}/booth-placements-bulk', [SiteMapBoothPlacementController::class, 'bulkUpdate'])->name('booth-placements.bulk-update');
        Route::put('/{siteMap}/booth-placements/{placement}', [SiteMapBoothPlacementController::class, 'update'])->name('booth-placements.update');
        Route::delete('/{siteMap}/booth-placements/{placement}', [SiteMapBoothPlacementController::class, 'destroy'])->name('booth-placements.destroy');
        Route::post('/{siteMap}/booth-placements/clear', [SiteMapBoothPlacementController::class, 'clear'])->name('booth-placements.clear');

        // 2. カラーコーン配置図 API
        Route::get('/{siteMap}/cone-data', [SiteMapConeObjectController::class, 'data'])->name('cone.data');
        Route::post('/{siteMap}/cone-clear', [SiteMapConeObjectController::class, 'clear'])->name('cone.clear');
        Route::post('/{siteMap}/cones', [SiteMapConeObjectController::class, 'storeCone'])->name('cones.store');
        Route::put('/{siteMap}/cones-bulk', [SiteMapConeObjectController::class, 'bulkUpdateCones'])->name('cones.bulk-update');
        Route::put('/{siteMap}/cones/{siteMapCone}', [SiteMapConeObjectController::class, 'updateCone'])->name('cones.update');
        Route::delete('/{siteMap}/cones/{siteMapCone}', [SiteMapConeObjectController::class, 'destroyCone'])->name('cones.destroy');
        Route::post('/{siteMap}/cone-lines', [SiteMapConeObjectController::class, 'storeConeLine'])->name('cone-lines.store');
        Route::post('/{siteMap}/cone-bars', [SiteMapConeObjectController::class, 'storeBar'])->name('cone-bars.store');
        Route::put('/{siteMap}/cone-bars/{siteMapConeBar}', [SiteMapConeObjectController::class, 'updateBar'])->name('cone-bars.update');
        Route::delete('/{siteMap}/cone-bars/{siteMapConeBar}', [SiteMapConeObjectController::class, 'destroyBar'])->name('cone-bars.destroy');
        Route::post('/{siteMap}/cone-barricades', [SiteMapConeObjectController::class, 'storeBarricade'])->name('cone-barricades.store');
        Route::put('/{siteMap}/cone-barricades-bulk', [SiteMapConeObjectController::class, 'bulkUpdateBarricades'])->name('cone-barricades.bulk-update');
        Route::put('/{siteMap}/cone-barricades/{siteMapBarricade}', [SiteMapConeObjectController::class, 'updateBarricade'])->name('cone-barricades.update');
        Route::delete('/{siteMap}/cone-barricades/{siteMapBarricade}', [SiteMapConeObjectController::class, 'destroyBarricade'])->name('cone-barricades.destroy');

        // 3. 搬入・搬出経路図 API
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
    });
});
