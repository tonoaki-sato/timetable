<?php

use App\Http\Controllers\FeatureSettingController;
use App\Http\Controllers\FestivalEditionController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffCsvController;
use App\Http\Controllers\StaffPrintController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VendorCsvController;
use App\Http\Controllers\VendorEvaluationController;
use App\Http\Controllers\VendorRelationController;
use Illuminate\Support\Facades\Route;

// ユーザー管理
Route::resource('users', UserController::class)->except(['create', 'show', 'edit']);
Route::get('/profile', [UserController::class, 'profile'])->name('profile');

// スケジュール管理
Route::get('schedules/pdf', [ScheduleController::class, 'pdf'])->name('schedules.pdf');
Route::get('schedules/ics', [ScheduleController::class, 'exportAllIcs'])->name('schedules.ics.all');
Route::get('schedules/{schedule}/ics', [ScheduleController::class, 'exportIcs'])->name('schedules.ics');
Route::resource('schedules', ScheduleController::class)->except(['create', 'show', 'edit']);

// 現場スタッフ管理
Route::get('staff/export-csv', [StaffCsvController::class, 'export'])->name('staff.export-csv');
Route::get('staff/print-cards', [StaffPrintController::class, 'printCards'])->name('staff.print-cards');
Route::get('staff/{staff}/print-card', [StaffPrintController::class, 'printSingleCard'])->name('staff.print-card');
Route::get('staff/pdf', [StaffController::class, 'pdf'])->name('staff.pdf');
Route::get('staff/{staff}/qr', [StaffController::class, 'qr'])->name('staff.qr');
Route::post('staff/{staff}/regenerate-token', [StaffController::class, 'regenerateToken'])->name('staff.regenerate-token');
Route::resource('staff', StaffController::class)->except(['create', 'show', 'edit']);

// 組織管理
Route::post('organizations/reorder', [OrganizationController::class, 'reorder'])->name('organizations.reorder');
Route::get('organizations/pdf', [OrganizationController::class, 'print'])->name('organizations.pdf');
Route::get('organizations/staff-list-pdf', [OrganizationController::class, 'staffListPdf'])->name('organizations.staff-list-pdf');
Route::resource('organizations', OrganizationController::class)->except(['create']);

// 汎用機能オン・オフ＆日時設定
Route::put('feature-settings/{featureKey}', [FeatureSettingController::class, 'update'])->name('feature-settings.update');
Route::patch('feature-settings/{featureKey}/toggle', [FeatureSettingController::class, 'toggle'])->name('feature-settings.toggle');

// 開催回次管理
Route::resource('festival-editions', FestivalEditionController::class)->except(['create', 'show', 'edit']);

// 出展・出店者マスター管理（scopeBindingsで親子整合性を強制）
Route::get('vendors/export-csv', [VendorCsvController::class, 'export'])->name('vendors.export-csv');
Route::post('vendors/import-csv', [VendorCsvController::class, 'import'])->name('vendors.import-csv');
Route::resource('vendors', VendorController::class)->except(['create', 'show', 'edit']);
Route::scopeBindings()->group(function () {
    Route::post('vendors/{vendor}/evaluations', [VendorEvaluationController::class, 'store'])->name('vendors.evaluations.store');
    Route::delete('vendors/{vendor}/evaluations/{evaluation}', [VendorEvaluationController::class, 'destroy'])->name('vendors.evaluations.destroy');
    Route::post('vendors/{vendor}/relations', [VendorRelationController::class, 'store'])->name('vendors.relations.store');
    Route::delete('vendors/{vendor}/relations/{relation}', [VendorRelationController::class, 'destroy'])->name('vendors.relations.destroy');
});
