<?php

namespace App\Http\Controllers;

use App\Actions\Section\DownloadSectionRollCallPdfAction;
use App\Actions\Staff\ExportStaffShiftIcsAction;
use App\Http\Requests\ShowStaffShiftRequest;
use App\Http\Requests\StoreSectionRequestFromShiftRequest;
use App\Models\EditionSection;
use App\Models\Staff;
use App\Services\StaffService;
use App\Services\StaffShiftService;
use App\Services\StaffShiftViewService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class StaffShiftController extends Controller
{
    public function __construct(
        protected StaffService $staffService,
        protected StaffShiftViewService $shiftViewService,
        protected StaffShiftService $shiftService,
    ) {}

    /**
     * 現場マイタイムテーブル画面の表示
     */
    public function show(ShowStaffShiftRequest $request, string $token): View
    {
        $staff = $this->resolveActiveStaffOrAbort($token, '指定されたタイムテーブルが見つかりません。');

        // 端末自動認識用の長期Cookie（30日間）を安全属性付きで保持
        Cookie::queue(Cookie::make(
            name: 'staff_token',
            value: $staff->access_token,
            minutes: 60 * 24 * 30,
            path: '/',
            domain: null,
            secure: (bool) (config('session.secure') ?? $request->isSecure()),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        ));
        $request->session()->put('staff_id', $staff->id);

        $timetableFilter = $request->validated('timetable_id');
        $viewData = $this->shiftViewService->getMyShiftViewData($staff, is_string($timetableFilter) ? $timetableFilter : null);

        return view('staff.myshift', $viewData->toArray());
    }

    /**
     * 現場マイシフトの .ics (iCalendar) エクスポート
     */
    public function exportIcs(
        ShowStaffShiftRequest $request,
        string $token,
        ExportStaffShiftIcsAction $exportStaffShiftIcsAction
    ): Response {
        $staff = $this->resolveActiveStaffOrAbort($token);

        $timetableFilter = $request->validated('timetable_id');

        return $exportStaffShiftIcsAction->execute(
            $staff,
            is_string($timetableFilter) ? $timetableFilter : null
        );
    }

    /**
     * 班長による自班（親班長時は管轄子班含む）の固定メンバー点呼表PDFダウンロード
     */
    public function downloadRollCallPdf(
        string $token,
        EditionSection $editionSection,
        DownloadSectionRollCallPdfAction $downloadRollCallPdfAction
    ): Response {
        $staff = $this->resolveActiveStaffOrAbort($token);

        if (! $editionSection->isLedBy((int) $staff->id)) {
            abort(403, '担当する班の班長のみ点呼表PDFをダウンロードできます。');
        }

        return $downloadRollCallPdfAction->executeForEditionSection($editionSection, includeChildren: true);
    }

    /**
     * 班長による管理者（本部）への人員不足要請・必要機材申請の送信
     */
    public function storeSectionRequest(
        StoreSectionRequestFromShiftRequest $request,
        string $token,
        EditionSection $editionSection
    ): JsonResponse|RedirectResponse {
        $staff = $this->resolveActiveStaffOrAbort($token);

        if (! $editionSection->isLedBy((int) $staff->id)) {
            abort(403, '担当する班の班長のみ管理者への要請・申請を行えます。');
        }

        try {
            $sectionRequest = $this->shiftService->createSectionRequestFromLeader($editionSection, $staff, $request->validated());
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $label = $sectionRequest->presenter()->typeLabel();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "管理者（本部）へ「{$label}」を送信しました。",
                'section_request' => $sectionRequest,
            ]);
        }

        return redirect()->route('staff.myshift', ['token' => $token])
            ->with('success', "管理者（本部）へ「{$label}」を送信しました。");
    }

    /**
     * アクセストークンから有効なスタッフを解決（見つからない・無効時は 404）
     */
    protected function resolveActiveStaffOrAbort(
        string $token,
        string $notFoundMessage = '指定されたスタッフが見つかりません。',
    ): Staff {
        $staff = $this->staffService->getStaffByToken($token);

        if (! $staff || ! $staff->is_active) {
            abort(404, $notFoundMessage);
        }

        return $staff;
    }

    /**
     * ドメイン例外時のJSON／リダイレクト共通レスポンス
     */
    protected function domainErrorResponse(Request $request, DomainException $e): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return back()->with('error', $e->getMessage());
    }
}
