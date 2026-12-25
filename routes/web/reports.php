<?php

use App\Http\Controllers\EditionPdfSnapshotController;
use App\Http\Controllers\PdfReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('pdf-reports')->name('pdf-reports.')->group(function () {
    Route::get('/', [PdfReportController::class, 'index'])->name('index');
    Route::post('/snapshots', [EditionPdfSnapshotController::class, 'store'])->name('snapshots.store');
    Route::post('/snapshots/bulk', [EditionPdfSnapshotController::class, 'bulkStore'])->name('snapshots.bulk-store');
    Route::get('/snapshots/{snapshot}/download', [EditionPdfSnapshotController::class, 'download'])->name('snapshots.download');
    Route::patch('/snapshots/{snapshot}', [EditionPdfSnapshotController::class, 'update'])->name('snapshots.update');
    Route::delete('/snapshots/{snapshot}', [EditionPdfSnapshotController::class, 'destroy'])->name('snapshots.destroy');
});
