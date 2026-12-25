<?php

use App\Http\Controllers\GozaApplicationController;
use App\Http\Controllers\GozaApplicationImportController;
use App\Http\Controllers\GozaCheckinController;
use App\Http\Controllers\GozaIncidentController;
use App\Http\Controllers\GozaPricingController;
use App\Http\Controllers\GozaReportController;
use App\Http\Controllers\GozaRosterController;
use App\Http\Controllers\GozaSettlementController;
use Illuminate\Support\Facades\Route;

Route::prefix('goza')->name('goza.')->group(function () {
    // 当日受付・集金
    Route::get('checkin', [GozaCheckinController::class, 'index'])->name('checkin.index');
    Route::post('checkin/bulk', [GozaCheckinController::class, 'bulkUpdate'])->name('checkin.bulk-update');

    // インシデント記録
    Route::get('incidents', [GozaIncidentController::class, 'index'])->name('incidents.index');
    Route::post('incidents', [GozaIncidentController::class, 'store'])->name('incidents.store');
    Route::delete('incidents/{gozaIncident}', [GozaIncidentController::class, 'destroy'])->name('incidents.destroy');

    // 各種帳票出力
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('permits-pdf', [GozaReportController::class, 'permitsPdf'])->name('permits-pdf');
        Route::get('health-center-pdf', [GozaReportController::class, 'healthCenterPdf'])->name('health-center-pdf');
        Route::get('reception-ledger-pdf', [GozaReportController::class, 'receptionLedgerPdf'])->name('reception-ledger-pdf');
        Route::get('equipment-handover-pdf', [GozaReportController::class, 'equipmentHandoverPdf'])->name('equipment-handover-pdf');
        Route::get('setup-patrol-pdf', [GozaReportController::class, 'setupPatrolPdf'])->name('setup-patrol-pdf');
        Route::get('extra-bag-sales-pdf', [GozaReportController::class, 'extraBagSalesPdf'])->name('extra-bag-sales-pdf');
        Route::get('reception-ledger-csv', [GozaReportController::class, 'receptionLedgerCsv'])->name('reception-ledger-csv');
    });

    // 随時改定料金・品目単価マスター
    Route::prefix('pricing')->name('pricing.')->group(function () {
        Route::get('/', [GozaPricingController::class, 'index'])->name('index');
        Route::put('fees/{feeMaster}', [GozaPricingController::class, 'updateFeeMaster'])->name('fees.update');
        Route::post('items', [GozaPricingController::class, 'storeRentalItem'])->name('items.store');
        Route::put('items/{rentalItem}', [GozaPricingController::class, 'updateRentalItem'])->name('items.update');
        Route::delete('items/{rentalItem}', [GozaPricingController::class, 'destroyRentalItem'])->name('items.destroy');
    });

    // 申込台帳・28項目CSV取込・審査・通知
    Route::prefix('applications')->name('applications.')->group(function () {
        Route::get('import', [GozaApplicationImportController::class, 'index'])->name('import');
        Route::post('import/preview', [GozaApplicationImportController::class, 'preview'])->name('import.preview');
        Route::post('import/commit', [GozaApplicationImportController::class, 'commit'])->name('import.commit');
        Route::get('pdf', [GozaApplicationController::class, 'exportPdf'])->name('pdf');
        Route::get('/', [GozaApplicationController::class, 'index'])->name('index');
        Route::post('/', [GozaApplicationController::class, 'store'])->name('store');
        Route::patch('bulk-review', [GozaApplicationController::class, 'bulkReview'])->name('bulk-review');
        Route::put('{application}', [GozaApplicationController::class, 'update'])->name('update');
        Route::patch('{application}/review', [GozaApplicationController::class, 'review'])->name('review');
        Route::delete('{application}', [GozaApplicationController::class, 'destroy'])->name('destroy');
    });

    // 出店・機材・料金一覧（名簿）
    Route::prefix('roster')->name('roster.')->group(function () {
        Route::get('/', [GozaRosterController::class, 'index'])->name('index');
        Route::get('pdf', [GozaRosterController::class, 'exportPdf'])->name('pdf');
    });

    // 事後収支集計・年度評価確定
    Route::prefix('settlement')->name('settlement.')->group(function () {
        Route::get('/', [GozaSettlementController::class, 'index'])->name('index');
        Route::get('export-csv', [GozaSettlementController::class, 'exportCsv'])->name('export-csv');
        Route::post('evaluations', [GozaSettlementController::class, 'bulkSaveEvaluations'])->name('evaluations.bulk-save');
    });
});
