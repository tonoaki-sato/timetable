<?php

namespace App\Http\Controllers;

use App\Actions\Section\DownloadSectionRollCallPdfAction;
use App\Actions\Task\CopyEditionTaskGroupStaffAction;
use App\Actions\Timetable\DownloadTimetableAssignmentsPdfAction;
use App\Enums\AssignmentPhase;
use App\Enums\StaffMobilityType;
use App\Enums\TaskGroupStaffRole;
use App\Http\Requests\AttachSectionStaffRequest;
use App\Http\Requests\CopyEditionTaskGroupStaffRequest;
use App\Http\Requests\StoreEditionTaskGroupStaffRequest;
use App\Http\Requests\StoreSectionDispatchRequest;
use App\Http\Requests\UpdateSectionStaffRequest;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\EditionTaskGroupStaff;
use App\Models\FestivalEdition;
use App\Models\SectionDispatch;
use App\Models\TaskGroup;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\EditionTaskGroupStaffService;
use App\Services\SectionDispatchService;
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
        protected SectionDispatchService $dispatchService,
        protected EditionTaskGroupStaffService $taskGroupStaffService,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 人員割り当て統合ワークスペース（4タブ）画面の表示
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

        $initialTab = is_string($request->input('tab')) ? $request->input('tab') : null;
        $targetDate = is_string($request->input('date')) && trim($request->input('date')) !== ''
            ? $request->input('date')
            : $this->workspaceContextService->getSelectedTimetable($request)?->target_date?->toDateString();
        $filterFrom = is_string($request->input('free_from')) ? $request->input('free_from') : null;
        $filterTo = is_string($request->input('free_to')) ? $request->input('free_to') : null;

        $viewData = $this->dispatchService->getAssignmentWorkspaceViewData(
            edition: $edition,
            targetDate: $targetDate,
            initialTab: $initialTab,
            filterFrom: $filterFrom,
            filterTo: $filterTo,
        );
        $viewData['editions'] = $editions;
        $viewData['copySourceEditions'] = $editions
            ->reject(static fn (FestivalEdition $e): bool => (int) $e->id === (int) $edition->id)
            ->values();

        return view('assignments.index', $viewData);
    }

    /**
     * 担当班へのメンバー追加（計画配置 / 当日配置・流動可 / 専任固定）
     */
    public function attachSectionStaff(AttachSectionStaffRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        $editionSection = EditionSection::with('section')->findOrFail((int) $validated['edition_section_id']);
        $phase = AssignmentPhase::from((string) $validated['assignment_phase']);
        $mobility = StaffMobilityType::from((string) $validated['mobility_type']);

        try {
            $assignment = $this->dispatchService->attachSectionStaff(
                edition: $edition,
                editionSection: $editionSection,
                staffId: (int) $validated['staff_id'],
                phase: $phase,
                mobility: $mobility,
                targetDate: $validated['target_date'] ?? null,
                notes: $validated['notes'] ?? null,
            );
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $message = "「{$editionSection->name}」に{$phase->label()}としてメンバーを追加しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'assignment_id' => $assignment->id,
            ], 201);
        }

        return redirect()->route('assignments.index', array_filter([
            'festival_edition_id' => $edition->id,
            'date' => $validated['target_date'] ?? $request->input('redirect_date'),
            'tab' => 'sections',
        ]))->with('success', $message);
    }

    /**
     * 班所属メンバーの流動性区分・メモを更新
     */
    public function updateSectionStaff(
        UpdateSectionStaffRequest $request,
        EditionSectionStaff $editionSectionStaff
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $mobility = StaffMobilityType::from((string) $validated['mobility_type']);

        try {
            $updated = $this->dispatchService->updateSectionStaff(
                assignment: $editionSectionStaff,
                mobility: $mobility,
                notes: array_key_exists('notes', $validated) ? $validated['notes'] : null,
            );
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $staffName = $updated->staff?->name ?? 'スタッフ';
        $message = "{$staffName} さんの区分を「{$mobility->label()}」に更新しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->route('assignments.index', array_filter([
            'festival_edition_id' => $updated->editionSection?->festival_edition_id,
            'date' => $request->input('date'),
            'tab' => 'sections',
        ]))->with('success', $message);
    }

    /**
     * 担当班からのメンバー解除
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
            'tab' => 'sections',
        ]))->with('success', $message);
    }

    /**
     * タスクグループへの年次担当者割当（担当班とは疎結合）
     */
    public function storeTaskGroupStaff(StoreEditionTaskGroupStaffRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        $taskGroup = TaskGroup::findOrFail((int) $validated['task_group_id']);
        $role = TaskGroupStaffRole::from((string) $validated['role']);

        try {
            $result = $this->taskGroupStaffService->assignStaff(
                edition: $edition,
                taskGroup: $taskGroup,
                staffId: (int) $validated['staff_id'],
                role: $role,
                targetDate: $validated['target_date'] ?? null,
                notes: $validated['notes'] ?? null,
            );
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $staffName = $result['assignment']->staff?->name ?? 'スタッフ';
        $message = "「{$taskGroup->name}」に {$staffName} さんを{$role->label()}として割り当てました。";
        if ($result['conflicts'] !== []) {
            $conflictCount = count($result['conflicts']);
            $message .= "（※時間帯重複が {$conflictCount} 件あります。「空き時間」タブで確認してください）";
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'assignment_id' => $result['assignment']->id,
                'conflict_count' => count($result['conflicts']),
            ], 201);
        }

        return redirect()->route('assignments.index', array_filter([
            'festival_edition_id' => $edition->id,
            'date' => $request->input('redirect_date') ?? ($validated['target_date'] ?? null),
            'tab' => 'task_groups',
        ]))->with('success', $message);
    }

    /**
     * タスクグループ年次担当者割当の解除
     */
    public function destroyTaskGroupStaff(
        Request $request,
        EditionTaskGroupStaff $editionTaskGroupStaff
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', EditionSection::class);

        $editionTaskGroupStaff->loadMissing(['taskGroup', 'staff']);
        $editionId = (int) $editionTaskGroupStaff->festival_edition_id;
        $groupName = $editionTaskGroupStaff->taskGroup?->name ?? 'タスクグループ';
        $staffName = $editionTaskGroupStaff->staff?->name ?? 'スタッフ';

        $this->taskGroupStaffService->removeAssignment($editionTaskGroupStaff);

        $message = "「{$groupName}」から {$staffName} さんの担当割当を解除しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->route('assignments.index', array_filter([
            'festival_edition_id' => $editionId,
            'date' => $request->input('date'),
            'tab' => 'task_groups',
        ]))->with('success', $message);
    }

    /**
     * 過去の開催回次からタスクグループ年次担当を一括コピー
     */
    public function copyTaskGroupStaff(
        CopyEditionTaskGroupStaffRequest $request,
        CopyEditionTaskGroupStaffAction $copyAction
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $source = FestivalEdition::findOrFail((int) $validated['source_edition_id']);
        $target = FestivalEdition::findOrFail((int) $validated['target_edition_id']);

        try {
            $result = $copyAction->execute($source, $target);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $message = "「{$source->name}」からタスクグループ担当 {$result['copied_count']} 件をコピーしました。"
            .($result['skipped_count'] > 0 ? "（既存 {$result['skipped_count']} 件はスキップ）" : '');

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'copied_count' => $result['copied_count'],
                'skipped_count' => $result['skipped_count'],
            ]);
        }

        return redirect()->route('assignments.index', array_filter([
            'festival_edition_id' => $target->id,
            'date' => $request->input('date'),
            'tab' => 'task_groups',
        ]))->with('success', $message);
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
                targetTaskGroupId: isset($validated['target_task_group_id']) ? (int) $validated['target_task_group_id'] : null,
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

        $targetDate = is_string($request->input('date')) && trim($request->input('date')) !== ''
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

        $targetDate = is_string($request->input('date')) && trim($request->input('date')) !== ''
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

        $targetDate = is_string($request->input('date')) && trim($request->input('date')) !== ''
            ? Carbon::parse($request->input('date'))->startOfDay()
            : $this->workspaceContextService->getSelectedTimetable($request)?->target_date?->copy()->startOfDay();

        return $rollCallPdfAction->executeForEditionSection($editionSection, includeChildren: false, targetDate: $targetDate);
    }

    /**
     * @param  Collection<int, FestivalEdition>  $editions
     */
    protected function resolveEdition(Request $request, $editions): ?FestivalEdition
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
