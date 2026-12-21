<?php

namespace App\Http\Controllers;

use App\Enums\Goza\GozaAttendanceStatus;
use App\Http\Requests\Goza\BulkUpdateGozaCheckinsRequest;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\Timetable;
use App\Services\GozaCheckinService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GozaCheckinController extends Controller
{
    public function __construct(
        protected GozaCheckinService $checkinService,
    ) {}

    /**
     * 当日受付・集金（チェックシート印刷ハブ・事後一括転記）画面
     */
    public function index(Request $request, Timetable $timetable): View
    {
        $this->authorize('viewAny', GozaDayCheckin::class);

        $search = $request->string('search')->toString();
        $filter = $request->string('filter')->toString();
        $data = $this->checkinService->getReceptionData($timetable);

        return view('goza.checkin.index', [
            'timetable' => $timetable,
            'rows' => $data['rows'],
            'itemSales' => $data['item_sales'],
            'consumableItems' => $data['consumable_items'],
            'summary' => $data['summary'],
            'search' => $search,
            'filter' => $filter,
            'attendanceStatuses' => GozaAttendanceStatus::cases(),
            'canViewSensitive' => $request->user()?->can('viewSensitive', GozaApplication::class) ?? false,
        ]);
    }

    /**
     * 事後転記（受付・集金＋当日追加販売明細）を一括保存
     */
    public function bulkUpdate(BulkUpdateGozaCheckinsRequest $request, Timetable $timetable): RedirectResponse
    {
        $records = array_values($request->validated('records', []));
        $itemSales = array_values($request->validated('item_sales', []));

        $savedCount = $this->checkinService->bulkRecordReceptions($timetable, $records, $itemSales);

        return redirect()
            ->route('timetables.goza.checkin.index', $timetable)
            ->with('success', "当日受付・集金 {$savedCount}件 および当日追加販売 ".count($itemSales).'件を一括保存しました。');
    }
}
