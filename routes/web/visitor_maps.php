<?php

use App\Http\Controllers\VisitorMapCategoryController;
use App\Http\Controllers\VisitorMapController;
use App\Http\Controllers\VisitorMapEditorApiController;
use App\Http\Controllers\VisitorMapFacilityController;
use App\Http\Controllers\VisitorMapSpotController;
use Illuminate\Support\Facades\Route;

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
    Route::get('{visitorMap}/assets/{slot}', [VisitorMapController::class, 'asset'])
        ->whereIn('slot', ['north-base', 'south-base', 'north-emblem', 'south-emblem'])
        ->name('assets.show');

    Route::get('{visitorMap}/data', [VisitorMapEditorApiController::class, 'data'])->name('data');
    Route::get('{visitorMap}/sync-preview', [VisitorMapEditorApiController::class, 'syncPreview'])->name('sync-preview');
    Route::post('{visitorMap}/sync-apply', [VisitorMapEditorApiController::class, 'syncApply'])->name('sync-apply');
    Route::post('{visitorMap}/auto-align', [VisitorMapEditorApiController::class, 'autoAlign'])->name('auto-align');
    Route::post('{visitorMap}/restore-positions', [VisitorMapEditorApiController::class, 'restorePositions'])->name('restore-positions');

    Route::scopeBindings()->group(function () {
        Route::post('{visitorMap}/categories', [VisitorMapCategoryController::class, 'store'])->name('categories.store');
        Route::put('{visitorMap}/categories/{category}', [VisitorMapCategoryController::class, 'update'])->name('categories.update');
        Route::delete('{visitorMap}/categories/{category}', [VisitorMapCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::post('{visitorMap}/spots', [VisitorMapSpotController::class, 'store'])->name('spots.store');
        Route::post('{visitorMap}/spots/renumber', [VisitorMapSpotController::class, 'renumber'])->name('spots.renumber');
        Route::post('{visitorMap}/spots/restore-numbers', [VisitorMapSpotController::class, 'restoreNumbers'])->name('spots.restore-numbers');
        Route::post('{visitorMap}/spots/swap-positions', [VisitorMapSpotController::class, 'swapPositions'])->name('spots.swap-positions');
        Route::put('{visitorMap}/spots/{spot}', [VisitorMapSpotController::class, 'update'])->name('spots.update');
        Route::delete('{visitorMap}/spots/{spot}', [VisitorMapSpotController::class, 'destroy'])->name('spots.destroy');

        Route::post('{visitorMap}/facilities', [VisitorMapFacilityController::class, 'store'])->name('facilities.store');
        Route::put('{visitorMap}/facilities/{facility}', [VisitorMapFacilityController::class, 'update'])->name('facilities.update');
        Route::delete('{visitorMap}/facilities/{facility}', [VisitorMapFacilityController::class, 'destroy'])->name('facilities.destroy');
    });
});
