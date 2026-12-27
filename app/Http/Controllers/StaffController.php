<?php

namespace App\Http\Controllers;

use App\Actions\Staff\DownloadStaffListPdfAction;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Models\FeatureSetting;
use App\Models\Staff;
use App\Services\FeatureSettingService;
use App\Services\StaffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(
        protected StaffService $staffService,
        protected DownloadStaffListPdfAction $downloadStaffListPdfAction,
        protected FeatureSettingService $featureSettingService,
    ) {}

    /**
     * スタッフ一覧・検索画面の表示（JSONリクエスト時は絞り込み結果を返却）
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', Staff::class);

        $search = $request->filled('search') ? (string) $request->input('search') : null;
        $status = $request->has('status') && $request->input('status') !== '' ? (string) $request->input('status') : null;
        $staffAttribute = $request->filled('staff_attribute') ? (string) $request->input('staff_attribute') : null;
        $sort = $request->filled('sort') ? (string) $request->query('sort') : null;
        $direction = $request->filled('direction') ? (string) $request->query('direction') : null;

        if ($request->wantsJson()) {
            $user = $request->user();
            $filtered = $this->staffService->getFilteredStaff(
                search: $search,
                status: $status,
                staffAttribute: $staffAttribute,
                sort: $sort,
                direction: $direction,
            );
            $totalCount = $this->staffService->getTotalCount();

            return response()->json([
                'success' => true,
                'total_count' => $totalCount,
                'filtered_count' => $filtered->count(),
                'staff' => $filtered->map(
                    static fn (Staff $staff): array => $staff->presenter()->toModalPayload(
                        canUpdate: $user?->can('update', $staff) ?? false,
                        canDelete: $user?->can('delete', $staff) ?? false,
                        canViewToken: $user?->can('viewToken', $staff) ?? false,
                    )
                )->values(),
            ]);
        }

        $viewData = $this->staffService->getIndexViewData(
            search: $search,
            status: $status,
            staffAttribute: $staffAttribute,
            sort: $sort,
            direction: $direction,
        );

        $selfRegistrationStatus = $this->featureSettingService->getFeatureStatus(
            FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION
        );
        $viewData['selfRegistrationStatus'] = $selfRegistrationStatus;
        $viewData['selfRegistrationSetting'] = $selfRegistrationStatus['feature'];

        return view('staff.index', $viewData);
    }

    /**
     * スタッフ一覧 A4縦・2段組PDFのダウンロード
     */
    public function pdf(Request $request): Response
    {
        $this->authorize('viewAny', Staff::class);

        $festivalEditionId = $request->filled('festival_edition_id') && is_numeric($request->input('festival_edition_id'))
            ? (int) $request->input('festival_edition_id')
            : null;

        return $this->downloadStaffListPdfAction->execute(
            search: $request->input('search'),
            status: $request->input('status'),
            staffAttribute: $request->input('staff_attribute'),
            festivalEditionId: $festivalEditionId,
        );
    }

    /**
     * QRコードモーダル表示用データの取得
     */
    public function qr(Staff $staff): JsonResponse
    {
        $this->authorize('viewToken', $staff);

        return response()->json([
            'success' => true,
            ...$this->staffService->getQrModalData($staff)->toArray(),
        ]);
    }

    /**
     * スタッフ新規登録処理
     */
    public function store(StoreStaffRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Staff::class);

        $staff = $this->staffService->createStaff($request->validated());
        $message = "スタッフ「{$staff->name}」を登録しました。";

        if ($request->wantsJson()) {
            $user = $request->user();
            $request->session()->flash('success', $message);

            return response()->json([
                'success' => true,
                'message' => $message,
                'staff' => $staff->presenter()->toModalPayload(
                    canUpdate: $user?->can('update', $staff) ?? false,
                    canDelete: $user?->can('delete', $staff) ?? false,
                    canViewToken: $user?->can('viewToken', $staff) ?? false,
                ),
            ], 201);
        }

        return redirect()->route('staff.index')->with('success', $message);
    }

    /**
     * スタッフ情報更新処理
     */
    public function update(UpdateStaffRequest $request, Staff $staff): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $staff);

        $this->staffService->updateStaff($staff, $request->validated());
        $staff->refresh();
        $message = "スタッフ「{$staff->name}」の情報を更新しました。";

        if ($request->wantsJson()) {
            $user = $request->user();
            $request->session()->flash('success', $message);

            return response()->json([
                'success' => true,
                'message' => $message,
                'staff' => $staff->presenter()->toModalPayload(
                    canUpdate: $user?->can('update', $staff) ?? false,
                    canDelete: $user?->can('delete', $staff) ?? false,
                    canViewToken: $user?->can('viewToken', $staff) ?? false,
                ),
            ]);
        }

        return redirect()->route('staff.index')->with('success', $message);
    }

    /**
     * スタッフ削除処理
     */
    public function destroy(Request $request, Staff $staff): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $staff);

        $name = $staff->name;
        $this->staffService->deleteStaff($staff);
        $message = "スタッフ「{$name}」を削除しました。";

        if ($request->wantsJson()) {
            $request->session()->flash('success', $message);

            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->route('staff.index')->with('success', $message);
    }

    /**
     * スタッフのアクセストークン再生成処理
     */
    public function regenerateToken(Request $request, Staff $staff): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $staff);

        $this->staffService->regenerateAccessToken($staff);
        $staff->refresh();
        $message = "スタッフ「{$staff->name}」の名札トークンを再発行しました。以前のQRコードとURLは無効化（404）されました。新しい名札カードを印刷してください。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                ...$this->staffService->getQrModalData($staff)->toArray(),
            ]);
        }

        return redirect()->route('staff.index')
            ->with('reissued_success', true)
            ->with('success', $message);
    }
}
