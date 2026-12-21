<?php

namespace App\Http\Controllers;

use App\DTOs\Goza\GozaReceptionSummaryDTO;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Http\Requests\Goza\BulkUpdateGozaCheckinsRequest;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Services\GozaCheckinService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GozaCheckinController extends Controller
{
    public function __construct(
        protected GozaCheckinService $checkinService,
        protected WorkspaceContextService $workspaceContext,
    ) {}

    /**
     * 当日受付・集金（開催回次統合・両日一括転記・帳票印刷ハブ）画面
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', GozaDayCheckin::class);

        $edition = $this->resolveEdition($request);
        $search = $request->string('search')->toString();
        $filter = $request->string('filter')->toString();

        if ($edition === null) {
            return view('goza.checkin.index', [
                'edition' => null,
                'dayLabels' => [1 => '1日目', 2 => '2日目'],
                'periodLabel' => '',
                'rows' => [],
                'itemSales' => [],
                'consumableItems' => collect(),
                'summary' => new GozaReceptionSummaryDTO,
                'search' => $search,
                'filter' => $filter,
                'attendanceStatuses' => GozaAttendanceStatus::cases(),
                'canViewSensitive' => $request->user()?->can('viewSensitive', GozaApplication::class) ?? false,
            ]);
        }

        $data = $this->checkinService->getReceptionData($edition);

        return view('goza.checkin.index', [
            'edition' => $edition,
            'dayLabels' => $data['day_labels'],
            'periodLabel' => $data['period_label'],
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
     * 事後転記（両日受付・集金＋当日追加販売明細）を一括保存
     */
    public function bulkUpdate(BulkUpdateGozaCheckinsRequest $request): RedirectResponse
    {
        $edition = $this->resolveEditionOrFail($request);
        $records = array_values($request->validated('records', []));
        $itemSales = array_values($request->validated('item_sales', []));

        $savedCount = $this->checkinService->bulkRecordReceptions($edition, $records, $itemSales);

        return redirect()
            ->route('goza.checkin.index', ['festival_edition_id' => $edition->id])
            ->with('success', "当日受付・集金 {$savedCount}件 および当日追加販売 ".count($itemSales).'件を一括保存しました。');
    }

    protected function resolveEdition(Request $request): ?FestivalEdition
    {
        $editionId = $request->integer('festival_edition_id');
        if ($editionId > 0) {
            return FestivalEdition::find($editionId);
        }

        return $this->workspaceContext->getSelectedEdition($request)
            ?? FestivalEdition::orderedDesc()->first();
    }

    protected function resolveEditionOrFail(Request $request): FestivalEdition
    {
        $editionId = $request->integer('festival_edition_id');
        if ($editionId > 0) {
            return FestivalEdition::findOrFail($editionId);
        }

        return $this->workspaceContext->getSelectedEdition($request)
            ?? FestivalEdition::orderedDesc()->firstOrFail();
    }
}
