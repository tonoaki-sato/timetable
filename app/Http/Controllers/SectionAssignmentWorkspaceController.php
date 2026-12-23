<?php

namespace App\Http\Controllers;

use App\Actions\Section\CopyEditionSectionsAction;
use App\Actions\Section\DownloadSectionRollCallPdfAction;
use App\Actions\Section\DownloadSectionsPdfAction;
use App\Actions\Staff\RegisterWalkInStaffAction;
use App\Actions\Timetable\DownloadTimetableAssignmentsPdfAction;
use App\Enums\SectionStaffRole;
use App\Http\Requests\AttachSectionStaffRequest;
use App\Http\Requests\BulkStoreEditionSectionsRequest;
use App\Http\Requests\CopyEditionSectionsRequest;
use App\Http\Requests\StoreEditionSectionRequest;
use App\Http\Requests\StoreSectionDispatchRequest;
use App\Http\Requests\StoreWalkInStaffRequest;
use App\Http\Requests\UpdateEditionSectionRequest;
use App\Http\Requests\UpdateSectionStaffRequest;
use App\Http\Requests\UpsertStaffDayCheckinRequest;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Models\SectionDispatch;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\EditionSectionService;
use App\Services\QRCodeService;
use App\Services\SectionDispatchService;
use App\Services\StaffDayCheckinService;
use App\Services\WorkspaceContextService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SectionAssignmentWorkspaceController extends Controller
{
    public function __construct(
        protected EditionSectionService $editionSectionService,
        protected SectionDispatchService $dispatchService,
        protected StaffDayCheckinService $checkinService,
        protected QRCodeService $qrCodeService,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 人員配置 統合ワークスペース（3タブ: 編成・計画配置 / 当日受付・飛び込み / 空き時間・応援派遣）
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', EditionSection::class);

        $editions = $this->editionRepository->getAllWithCounts();
        $edition = $this->resolveEdition($request, $editions);

        if ($edition === null) {
            return view('assignments.index', [
                'edition' => null,
                'editions' => $editions,
            ]);
        }

        $context = $this->workspaceContextService->resolve($request);
        $initialTab = is_string($request->input('tab')) ? $request->input('tab') : null;
        $dateParam = $request->input('date');
        $allDatesScope = $dateParam === 'all';
        $targetDate = is_string($dateParam) && trim($dateParam) !== '' && $dateParam !== 'all'
            ? $dateParam
            : $context->timetable?->target_date?->toDateString();
        $filterFrom = is_string($request->input('free_from')) ? $request->input('free_from') : null;
        $filterTo = is_string($request->input('free_to')) ? $request->input('free_to') : null;

        $viewData = $this->dispatchService->getAssignmentWorkspaceViewData(
            edition: $edition,
            targetDate: $targetDate,
            initialTab: $initialTab,
            filterFrom: $filterFrom,
            filterTo: $filterTo,
            workspaceMode: $context->mode,
            allDatesScope: $allDatesScope,
        );
        $viewData['editions'] = $editions;
        $viewData['copySourceEditions'] = $editions
            ->reject(static fn (FestivalEdition $e): bool => (int) $e->id === (int) $edition->id)
            ->values();

        return view('assignments.index', $viewData);
    }

    /**
     * 単一の担当班を開催回次体制へ追加
     */
    public function storeSection(StoreEditionSectionRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        unset($validated['festival_edition_id']);

        $editionSection = $this->editionSectionService->createEditionSection($edition, $validated);
        $message = "担当班「{$editionSection->name}」を編成に追加しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'edition_section' => $editionSection->presenter()->toModalPayload(),
            ], 201);
        }

        return redirect()->route('assignments.index', [
            'festival_edition_id' => $edition->id,
            'tab' => 'planning',
        ])->with('success', $message);
    }

    /**
     * 担当班マスターから複数の担当班を開催回次体制へ一括追加
     */
    public function bulkStoreSections(BulkStoreEditionSectionsRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $created = $this->editionSectionService->bulkCreateFromMasters($edition, $validated['section_ids']);
        $count = $created->count();
        $message = $count > 0
            ? "担当班マスターから {$count} 件の担当班を編成に追加しました。"
            : '選択された担当班はすでにこの開催回次に編成されています。';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'added_count' => $count,
            ]);
        }

        return redirect()->route('assignments.index', [
            'festival_edition_id' => $edition->id,
            'tab' => 'planning',
        ])->with('success', $message);
    }

    /**
     * 過去の開催回次から担当班体制をコピー
     */
    public function copySectionsFrom(
        CopyEditionSectionsRequest $request,
        CopyEditionSectionsAction $copyAction
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $source = FestivalEdition::findOrFail((int) $validated['source_edition_id']);
        $target = FestivalEdition::findOrFail((int) $validated['target_edition_id']);
        $copyStaff = (bool) ($validated['copy_staff'] ?? true);

        try {
            $result = $copyAction->execute($source, $target, $copyStaff);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $message = "「{$source->name}」から {$result['copied_count']} 件の担当班体制をコピーしました。"
            .($result['skipped_count'] > 0 ? "（既存 {$result['skipped_count']} 件はスキップ）" : '');

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'copied_count' => $result['copied_count'],
                'skipped_count' => $result['skipped_count'],
            ]);
        }

        return redirect()->route('assignments.index', [
            'festival_edition_id' => $target->id,
            'tab' => 'planning',
        ])->with('success', $message);
    }

    /**
     * 開催回次別担当班の更新（集合場所・体制メモ・班長・計画メンバー）
     */
    public function updateSection(
        UpdateEditionSectionRequest $request,
        EditionSection $editionSection
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $syncAssignments = array_key_exists('leader_staff_ids', $validated)
            || array_key_exists('member_staff_ids', $validated)
            || $request->boolean('sync_assignments');

        $updated = $this->editionSectionService->updateEditionSection($editionSection, $validated, $syncAssignments);
        $message = "担当班「{$updated->name}」の設定を更新しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'edition_section' => $updated->presenter()->toModalPayload(),
            ]);
        }

        return redirect()->route('assignments.index', array_filter([
            'festival_edition_id' => $updated->festival_edition_id,
            'date' => $request->input('redirect_date'),
            'tab' => 'planning',
        ]))->with('success', $message);
    }

    /**
     * 開催回次別担当班の解除・削除
     */
    public function destroySection(Request $request, EditionSection $editionSection): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $editionSection);

        $editionId = (int) $editionSection->festival_edition_id;
        $result = $this->editionSectionService->deleteEditionSection($editionSection);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
            ]);
        }

        return redirect()->route('assignments.index', [
            'festival_edition_id' => $editionId,
            'tab' => 'planning',
        ])->with('success', $result['message']);
    }

    /**
     * 担当班への班長・メンバー配置
     */
    public function attachSectionStaff(AttachSectionStaffRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        $editionSection = EditionSection::with('section')->findOrFail((int) $validated['edition_section_id']);
        $role = SectionStaffRole::from((string) $validated['role']);
        $isDayOf = (bool) ($validated['is_day_of'] ?? false);
        $isFixed = (bool) ($validated['is_fixed'] ?? false);

        try {
            $assignment = $this->dispatchService->attachSectionStaff(
                edition: $edition,
                editionSection: $editionSection,
                staffId: (int) $validated['staff_id'],
                role: $role,
                isDayOf: $isDayOf,
                isFixed: $isFixed,
                targetDate: $validated['target_date'] ?? null,
                notes: $validated['notes'] ?? null,
            );
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $phaseLabel = $isDayOf ? '当日追加' : '計画配置';
        $message = "「{$editionSection->name}」に{$phaseLabel}（{$role->shortLabel()}）として配置しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'assignment_id' => $assignment->id,
            ], 201);
        }

        $redirectTab = in_array($request->input('redirect_tab'), ['planning', 'checkin', 'dispatch'], true)
            ? (string) $request->input('redirect_tab')
            : ($isDayOf ? 'checkin' : 'planning');

        return redirect()->route('assignments.index', array_filter([
            'festival_edition_id' => $edition->id,
            'date' => $request->input('redirect_date') ?? ($validated['target_date'] ?? null),
            'tab' => $redirectTab,
        ]))->with('success', $message);
    }

    /**
     * 班所属メンバーの役割・専任固定・メモを更新
     */
    public function updateSectionStaff(
        UpdateSectionStaffRequest $request,
        EditionSectionStaff $editionSectionStaff
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $role = array_key_exists('role', $validated) ? SectionStaffRole::from((string) $validated['role']) : null;
        $isFixed = array_key_exists('is_fixed', $validated) ? (bool) $validated['is_fixed'] : null;

        try {
            $updated = $this->dispatchService->updateSectionStaff(
                assignment: $editionSectionStaff,
                role: $role,
                isFixed: $isFixed,
                notes: array_key_exists('notes', $validated) ? $validated['notes'] : null,
            );
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $staffName = $updated->staff?->name ?? 'スタッフ';
        $message = "{$staffName} さんの配置区分を更新しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->route('assignments.index', array_filter([
            'festival_edition_id' => $updated->editionSection?->festival_edition_id,
            'date' => $request->input('date'),
            'tab' => 'planning',
        ]))->with('success', $message);
    }

    /**
     * 担当班からのメンバー・班長解除
     */
    public function detachSectionStaff(
        Request $request,
        EditionSectionStaff $editionSectionStaff
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', EditionSection::class);

        $editionSectionStaff->loadMissing(['editionSection', 'staff']);
        $editionId = $editionSectionStaff->editionSection?->festival_edition_id;
        $sectionName = $editionSectionStaff->editionSection?->name ?? '担当班';
        $staffName = $editionSectionStaff->staff?->name ?? 'スタッフ';

        try {
            $this->dispatchService->detachSectionStaff($editionSectionStaff);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $message = "「{$sectionName}」から {$staffName} さんを解除しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->route('assignments.index', array_filter([
            'festival_edition_id' => $editionId,
            'date' => $request->input('date'),
            'tab' => 'planning',
        ]))->with('success', $message);
    }

    /**
     * 当日受付ステータス・配布物チェックの即時更新（非同期 fetch / フォーム両対応）
     */
    public function upsertCheckin(UpsertStaffDayCheckinRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        $targetDate = (string) $validated['target_date'];

        $checkin = $this->checkinService->upsertCheckin(
            edition: $edition,
            targetDate: $targetDate,
            staffId: (int) $validated['staff_id'],
            attributes: $validated,
            userId: $request->user()?->id,
        );

        $statusEnum = $checkin->attendance_status_enum;
        $staffName = $checkin->staff?->name ?? 'スタッフ';
        $message = "{$staffName} さんの受付状況を更新しました（{$statusEnum->label()}）。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'checkin' => [
                    'id' => (int) $checkin->id,
                    'staff_id' => (int) $checkin->staff_id,
                    'attendance_status' => $statusEnum->value,
                    'attendance_label' => $statusEnum->shortLabel(),
                    'checked_in_at_hi' => $checkin->checked_in_at?->format('H:i'),
                    'badge_distributed' => (bool) $checkin->badge_distributed,
                    'happi_distributed' => (bool) $checkin->happi_distributed,
                    'materials_distributed' => (bool) $checkin->materials_distributed,
                    'notes' => $checkin->notes,
                ],
            ]);
        }

        return redirect()->route('assignments.index', [
            'festival_edition_id' => $edition->id,
            'date' => $targetDate,
            'tab' => 'checkin',
        ])->with('success', $message);
    }

    /**
     * 当日飛び込み参加者の即時スタッフ作成・班配置・受付済登録
     */
    public function storeWalkIn(
        StoreWalkInStaffRequest $request,
        RegisterWalkInStaffAction $walkInAction
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        try {
            $result = $walkInAction->execute($edition, $validated, $request->user()?->id);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $staff = $result['staff'];
        $sectionName = $result['assignment']->editionSection?->name ?? '担当班';
        $myShiftUrl = $staff->presenter()->myShiftUrl();
        $message = "飛び込み参加者「{$staff->name}」さんを「{$sectionName}」へ即時配置・受付済にしました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'staff' => [
                    'id' => (int) $staff->id,
                    'name' => $staff->name,
                    'kana' => $staff->kana,
                    'affiliation' => $staff->affiliation,
                    'section_name' => $sectionName,
                    'myshift_url' => $myShiftUrl,
                    'qr_svg' => $this->qrCodeService->generateSvg($myShiftUrl, 200),
                ],
            ], 201);
        }

        return redirect()->route('assignments.index', [
            'festival_edition_id' => $edition->id,
            'date' => $validated['target_date'],
            'tab' => 'checkin',
        ])->with('success', $message);
    }

    /**
     * 本部または空き時間のある他班（流動可メンバー）から一時応援派遣
     */
    public function storeDispatch(StoreSectionDispatchRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        $targetDate = (string) $validated['target_date'];

        try {
            $dispatches = $this->dispatchService->dispatchStaff(
                edition: $edition,
                targetDate: $targetDate,
                sourceSectionId: (int) $validated['source_section_id'],
                targetSectionId: (int) $validated['target_section_id'],
                staffIds: $validated['staff_ids'],
                sectionRequestId: isset($validated['section_request_id']) ? (int) $validated['section_request_id'] : null,
                notes: isset($validated['notes']) && trim((string) $validated['notes']) !== '' ? trim((string) $validated['notes']) : null,
                userId: $request->user()?->id,
            );
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $count = $dispatches->count();
        $message = "{$count} 名を応援先班へ一時応援派遣しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'count' => $count,
            ], 201);
        }

        return redirect()->route('assignments.index', [
            'festival_edition_id' => $edition->id,
            'date' => $targetDate,
            'tab' => 'dispatch',
        ])->with('success', $message);
    }

    /**
     * 一時応援派遣中のスタッフを派遣元班へ帰任
     */
    public function returnDispatch(Request $request, SectionDispatch $dispatch): RedirectResponse|JsonResponse
    {
        $this->authorize('update', EditionSection::class);

        try {
            $returned = $this->dispatchService->returnToSourceSection($dispatch);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $staffName = $returned->staff?->name ?? 'スタッフ';
        $sourceName = $returned->sourceSection?->name ?? '派遣元班';
        $message = "{$staffName} さんを{$sourceName}へ帰任させました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'dispatch' => $returned,
            ]);
        }

        return redirect()->route('assignments.index', array_filter([
            'festival_edition_id' => $returned->festival_edition_id,
            'date' => $returned->target_date?->toDateString(),
            'tab' => 'dispatch',
        ]))->with('success', $message);
    }

    /**
     * 指定開催回次の担当班体制一覧PDFダウンロード
     */
    public function printSections(
        Request $request,
        DownloadSectionsPdfAction $downloadSectionsPdfAction
    ): Response {
        $this->authorize('viewAny', EditionSection::class);

        $editions = $this->editionRepository->getAllWithCounts();
        $edition = $this->resolveEdition($request, $editions);
        if ($edition === null) {
            abort(404, '対象の開催回次が見つかりません。');
        }

        return $downloadSectionsPdfAction->execute($edition);
    }

    /**
     * 開催回次別 班別人員配置・応援一覧表PDF（またはHTMLプレビュー）
     */
    public function printAssignments(
        Request $request,
        DownloadTimetableAssignmentsPdfAction $downloadAction
    ): Response|View {
        $this->authorize('viewAny', EditionSection::class);

        $editions = $this->editionRepository->getAllWithCounts();
        $edition = $this->resolveEdition($request, $editions);
        if ($edition === null) {
            abort(404, '対象の開催回次が見つかりません。');
        }

        $targetDate = is_string($request->input('date')) && trim($request->input('date')) !== '' && $request->input('date') !== 'all'
            ? Carbon::parse($request->input('date'))->startOfDay()
            : $this->workspaceContextService->getSelectedTimetable($request)?->target_date?->copy()->startOfDay();

        if ($request->boolean('preview')) {
            return view('timetables.print_assignments', $downloadAction->buildViewData($edition, $targetDate));
        }

        return $downloadAction->execute($edition, $targetDate);
    }

    /**
     * 開催回次内の全担当班 現場点呼表PDF一括ダウンロード
     */
    public function printRollCall(
        Request $request,
        DownloadSectionRollCallPdfAction $rollCallPdfAction
    ): Response {
        $this->authorize('viewAny', EditionSection::class);

        $editions = $this->editionRepository->getAllWithCounts();
        $edition = $this->resolveEdition($request, $editions);
        if ($edition === null) {
            abort(404, '対象の開催回次が見つかりません。');
        }

        $targetDate = is_string($request->input('date')) && trim($request->input('date')) !== '' && $request->input('date') !== 'all'
            ? Carbon::parse($request->input('date'))->startOfDay()
            : $this->workspaceContextService->getSelectedTimetable($request)?->target_date?->copy()->startOfDay();

        return $rollCallPdfAction->executeForEdition($edition, $targetDate);
    }

    /**
     * 指定担当班の現場点呼表PDFダウンロード
     */
    public function printSectionRollCall(
        Request $request,
        EditionSection $editionSection,
        DownloadSectionRollCallPdfAction $rollCallPdfAction
    ): Response {
        $this->authorize('view', $editionSection);

        $targetDate = is_string($request->input('date')) && trim($request->input('date')) !== '' && $request->input('date') !== 'all'
            ? Carbon::parse($request->input('date'))->startOfDay()
            : $this->workspaceContextService->getSelectedTimetable($request)?->target_date?->copy()->startOfDay();

        return $rollCallPdfAction->executeForEditionSection($editionSection, includeChildren: false, targetDate: $targetDate);
    }

    /**
     * @param  Collection<int, FestivalEdition>  $editions
     */
    protected function resolveEdition(Request $request, Collection $editions): ?FestivalEdition
    {
        if ($request->filled('festival_edition_id') && is_numeric($request->input('festival_edition_id'))) {
            $found = $editions->firstWhere('id', (int) $request->input('festival_edition_id'));
            if ($found instanceof FestivalEdition) {
                return $found;
            }
        }

        return $this->workspaceContextService->getSelectedEdition($request) ?? $editions->first();
    }

    protected function domainErrorResponse(Request $request, DomainException $e): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return back()->with('error', $e->getMessage())->withInput();
    }
}
