<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ManualController;
use App\Http\Controllers\PresentationController;
use App\Http\Controllers\StaffJoinController;
use App\Http\Controllers\StaffShiftController;
use App\Http\Controllers\WorkspaceContextController;
use App\Http\Middleware\ProtectTokenUrlResponse;
use Illuminate\Support\Facades\Route;

// 1. トップページ
Route::get('/', HomeController::class)->name('home');

// 2. スタッフセルフ登録ルート (未ログインでアクセス可)
Route::get('/join', [StaffJoinController::class, 'create'])->name('staff.join');
Route::post('/join', [StaffJoinController::class, 'store'])->name('staff.join.store')->middleware('throttle:5,1');
Route::get('/join/completed', [StaffJoinController::class, 'completed'])->name('staff.join.completed');

// 3. 現場マイタイムテーブル閲覧 & 動態操作・班長要請ルート (トークン認証)
Route::middleware(['throttle:60,1', ProtectTokenUrlResponse::class])->group(function () {
    Route::get('/my/shift/{token}', [StaffShiftController::class, 'show'])->name('staff.myshift');
    Route::get('/my/shift/{token}/ics', [StaffShiftController::class, 'exportIcs'])->name('staff.myshift.ics');
    Route::get('/my/shift/{token}/edition-sections/{editionSection}/roll-call-pdf', [StaffShiftController::class, 'downloadRollCallPdf'])->name('staff.myshift.roll-call-pdf');
    Route::post('/my/shift/{token}/edition-sections/{editionSection}/requests', [StaffShiftController::class, 'storeSectionRequest'])->name('staff.myshift.section-requests.store');
});

// 4. 認証・ログアウトルート
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// 5. 認証必須ルート
Route::middleware('auth')->group(function () {
    Route::post('/workspace-context', [WorkspaceContextController::class, 'update'])->name('workspace-context.update');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/realtime', [DashboardController::class, 'realtime'])->name('dashboard.realtime');
    Route::get('/search/quick', GlobalSearchController::class)->middleware('throttle:60,1')->name('search.quick');
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('/manual', [ManualController::class, 'index'])->name('manual.index');
    Route::get('/presentation', [PresentationController::class, 'index'])->name('presentation.index');

    require __DIR__.'/web/reports.php';
    require __DIR__.'/web/masters.php';
    require __DIR__.'/web/timetables.php';
    require __DIR__.'/web/assignments.php';
    require __DIR__.'/web/equipments.php';
    require __DIR__.'/web/goza.php';
    require __DIR__.'/web/site_maps.php';
    require __DIR__.'/web/visitor_maps.php';
});
