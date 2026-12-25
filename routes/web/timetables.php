<?php

use App\Http\Controllers\SectionController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskGroupController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\TimetableMatrixController;
use App\Http\Controllers\TimetablePrintController;
use Illuminate\Support\Facades\Route;

// タイムテーブル基本運行日 & 進行表PDF
Route::get('timetables/{timetable}/matrix-pdf', [TimetablePrintController::class, 'printMatrix'])->name('timetables.matrix-pdf');
Route::resource('timetables', TimetableController::class)->except(['create', 'edit']);

// タイムテーブル全体運行マトリクスビュー
Route::get('/timetable', [TimetableMatrixController::class, 'index'])->name('timetable.index');

// 担当班マスター管理
Route::post('sections/reorder', [SectionController::class, 'reorder'])->name('sections.reorder');
Route::resource('sections', SectionController::class)->except(['create', 'show', 'edit']);

// タスクグループ＆作業タスク
Route::patch('task-groups/{taskGroup}/assign-section', [TaskGroupController::class, 'assignSection'])->name('task-groups.assign-section');
Route::resource('task-groups', TaskGroupController::class)->only(['store', 'update', 'destroy']);

Route::post('tasks/common', [TaskController::class, 'storeCommon'])->name('tasks.common.store');
Route::resource('tasks', TaskController::class)->only(['index', 'store', 'update', 'destroy']);
