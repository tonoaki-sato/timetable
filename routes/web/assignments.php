<?php

use App\Http\Controllers\Assignments\AssignmentPrintController;
use App\Http\Controllers\Assignments\AssignmentWorkspaceController;
use App\Http\Controllers\Assignments\EditionSectionController;
use App\Http\Controllers\Assignments\SectionDispatchController;
use App\Http\Controllers\Assignments\SectionStaffAssignmentController;
use App\Http\Controllers\Assignments\StaffDayCheckinController;
use App\Http\Controllers\SectionRequestController;
use Illuminate\Support\Facades\Route;

Route::prefix('assignments')->name('assignments.')->group(function () {
    Route::get('/', [AssignmentWorkspaceController::class, 'index'])->name('index');
    Route::post('/sections', [EditionSectionController::class, 'store'])->name('sections.store');
    Route::post('/sections/bulk-store', [EditionSectionController::class, 'bulkStore'])->name('sections.bulk-store');
    Route::post('/sections/copy-from', [EditionSectionController::class, 'copyFrom'])->name('sections.copy-from');
    Route::put('/sections/{editionSection}', [EditionSectionController::class, 'update'])->name('sections.update');
    Route::delete('/sections/{editionSection}', [EditionSectionController::class, 'destroy'])->name('sections.destroy');

    Route::post('/section-staff', [SectionStaffAssignmentController::class, 'store'])->name('section-staff.store');
    Route::patch('/section-staff/{editionSectionStaff}', [SectionStaffAssignmentController::class, 'update'])->name('section-staff.update');
    Route::delete('/section-staff/{editionSectionStaff}', [SectionStaffAssignmentController::class, 'destroy'])->name('section-staff.destroy');

    Route::post('/checkins', [StaffDayCheckinController::class, 'upsert'])->name('checkins.upsert');
    Route::post('/walk-in', [StaffDayCheckinController::class, 'storeWalkIn'])->name('walk-in.store');

    Route::post('/dispatches', [SectionDispatchController::class, 'store'])->name('dispatches.store');
    Route::patch('/dispatches/{dispatch}/return', [SectionDispatchController::class, 'returnDispatch'])->name('dispatches.return');

    Route::get('/sections-pdf', [AssignmentPrintController::class, 'sectionsPdf'])->name('sections-pdf');
    Route::get('/assignments-pdf', [AssignmentPrintController::class, 'assignmentsPdf'])->name('assignments-pdf');
    Route::get('/roll-call-pdf', [AssignmentPrintController::class, 'rollCallPdf'])->name('roll-call-pdf');
    Route::get('/edition-sections/{editionSection}/roll-call-pdf', [AssignmentPrintController::class, 'sectionRollCallPdf'])->name('section-roll-call-pdf');
});

Route::patch('section-requests/{sectionRequest}/status', [SectionRequestController::class, 'updateStatus'])->name('section-requests.update-status');
