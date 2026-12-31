<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\BoothFacilityMasterController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\EquipmentCsvController;
use App\Http\Controllers\EquipmentRentalController;
use App\Http\Controllers\EquipmentRequirementController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\LocationTypeController;
use App\Http\Controllers\RentalBreakdownGroupController;
use App\Http\Controllers\SiteBaseMapController;
use Illuminate\Support\Facades\Route;

// レンタル資機材 数量・レンタル料管理（resource equipments より前に定義）
Route::prefix('equipments/rentals')->name('equipments.rentals.')->group(function () {
    Route::get('/', [EquipmentRentalController::class, 'index'])->name('index');
    Route::get('/breakdown', [EquipmentRentalController::class, 'breakdown'])->name('breakdown');
    Route::get('/breakdown/pdf', [EquipmentRentalController::class, 'exportBreakdownPdf'])->name('breakdown.pdf');
    Route::post('/breakdown/groups', [RentalBreakdownGroupController::class, 'store'])->name('breakdown.groups.store');
    Route::put('/breakdown/groups/{group}', [RentalBreakdownGroupController::class, 'update'])->name('breakdown.groups.update');
    Route::delete('/breakdown/groups/{group}', [RentalBreakdownGroupController::class, 'destroy'])->name('breakdown.groups.destroy');
    Route::post('/breakdown/groups/reorder', [RentalBreakdownGroupController::class, 'reorder'])->name('breakdown.groups.reorder');
    Route::put('/order', [EquipmentRentalController::class, 'updateOrder'])->name('order.update');
    Route::post('/initialize', [EquipmentRentalController::class, 'initializeMaster'])->name('initialize');
    Route::post('/lines', [EquipmentRentalController::class, 'storeLine'])->name('lines.store');
    Route::put('/lines/{line}', [EquipmentRentalController::class, 'updateLine'])->name('lines.update');
    Route::delete('/lines/{line}', [EquipmentRentalController::class, 'destroyLine'])->name('lines.destroy');
    Route::post('/lines/bulk-save', [EquipmentRentalController::class, 'bulkSaveLines'])->name('lines.bulk-save');
    Route::post('/lines/reorder', [EquipmentRentalController::class, 'reorderLines'])->name('lines.reorder');
    Route::post('/sync-requirements', [EquipmentRentalController::class, 'syncFromRequirements'])->name('sync-requirements');
    Route::post('/apply-master-prices', [EquipmentRentalController::class, 'applyMasterPrices'])->name('apply-master-prices');
    Route::post('/clone-edition', [EquipmentRentalController::class, 'cloneFromEdition'])->name('clone-edition');
    Route::get('/export-csv', [EquipmentRentalController::class, 'exportCsv'])->name('export-csv');
    Route::get('/pdf', [EquipmentRentalController::class, 'exportPdf'])->name('pdf');
});

// 年次必要資機材集計
Route::get('equipments/requirements', [EquipmentRequirementController::class, 'index'])->name('equipments.requirements.index');
Route::post('equipments/requirements/bulk-save', [EquipmentRequirementController::class, 'bulkSave'])->name('equipments.requirements.bulk-save');
Route::put('equipments/requirements/items/{equipment}', [EquipmentRequirementController::class, 'updateItem'])->name('equipments.requirements.items.update');
Route::post('equipments/requirements/sync-auto', [EquipmentRequirementController::class, 'syncAuto'])->name('equipments.requirements.sync-auto');
Route::post('equipments/requirements/clone-edition', [EquipmentRequirementController::class, 'cloneFromEdition'])->name('equipments.requirements.clone-edition');
Route::get('equipments/requirements/export-csv', [EquipmentRequirementController::class, 'exportCsv'])->name('equipments.requirements.export-csv');
Route::get('equipments/requirements/pdf', [EquipmentRequirementController::class, 'exportPdf'])->name('equipments.requirements.pdf');

// 資機材マスター
Route::get('equipments/export-csv', [EquipmentCsvController::class, 'export'])->name('equipments.export-csv');
Route::post('equipments/import-csv', [EquipmentCsvController::class, 'import'])->name('equipments.import-csv');
Route::resource('equipments', EquipmentController::class)->except(['create', 'show', 'edit']);

// 拠点マスター＆拠点種別
Route::post('locations/reorder', [LocationController::class, 'reorder'])->name('locations.reorder');
Route::resource('locations', LocationController::class)->except(['create', 'show', 'edit']);
Route::resource('location-types', LocationTypeController::class)->only(['store', 'update', 'destroy']);

// エリアマスター＆白地図マスター
Route::post('areas/reorder', [AreaController::class, 'reorder'])->name('areas.reorder');
Route::resource('areas', AreaController::class)->except(['create', 'show', 'edit']);
Route::get('site-base-maps/{siteBaseMap}/svg', [SiteBaseMapController::class, 'svg'])->name('site-base-maps.svg');
Route::get('site-base-maps/{siteBaseMap}/pdf', [SiteBaseMapController::class, 'pdf'])->name('site-base-maps.pdf');
Route::resource('site-base-maps', SiteBaseMapController::class)->except(['create', 'show', 'edit']);

// ブース・設備マスター台帳
Route::prefix('booth-facility-masters')->name('booth-facility-masters.')->group(function () {
    Route::get('/', [BoothFacilityMasterController::class, 'index'])->name('index');
    Route::post('/', [BoothFacilityMasterController::class, 'store'])->name('store');
    Route::put('/{boothFacilityMaster}', [BoothFacilityMasterController::class, 'update'])->name('update');
    Route::delete('/{boothFacilityMaster}', [BoothFacilityMasterController::class, 'destroy'])->name('destroy');
    Route::post('/copy-from', [BoothFacilityMasterController::class, 'copyFrom'])->name('copy-from');
});
