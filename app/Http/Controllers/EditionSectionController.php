<?php

namespace App\Http\Controllers;

use App\Actions\Section\CopyEditionSectionsAction;
use App\Http\Requests\BulkStoreEditionSectionsRequest;
use App\Http\Requests\CopyEditionSectionsRequest;
use App\Http\Requests\StoreEditionSectionRequest;
use App\Http\Requests\UpdateEditionSectionRequest;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\EditionSectionService;
use App\Services\WorkspaceContextService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class EditionSectionController extends Controller
{
    public function __construct(
        protected EditionSectionService $editionSectionService,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 開催回次別 担当班体制一覧・管理画面の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', EditionSection::class);

        $editions = $this->editionRepository->getAllWithCounts();
        $selectedEdition = $this->resolveEdition($request, $editions);

        $editionSections = collect();
        $availableMasterSections = collect();
        $activeStaff = $this->editionSectionService->getActiveStaffOrderedByAffiliation();
        $copySourceEditions = $selectedEdition !== null
            ? $editions->reject(static fn (FestivalEdition $e): bool => (int) $e->id === (int) $selectedEdition->id)->values()
            : collect();

        if ($selectedEdition !== null) {
            $editionSections = $this->editionSectionService->getEditionSectionsForEdition($selectedEdition);
            $availableMasterSections = $this->editionSectionService->getAvailableMasterSections($selectedEdition);
        }

        return view('edition_sections.index', [
            'edition' => $selectedEdition,
            'editions' => $editions,
            'copySourceEditions' => $copySourceEditions,
            'editionSections' => $editionSections,
            'availableMasterSections' => $availableMasterSections,
            'activeStaff' => $activeStaff,
        ]);
    }

    /**
     * 単一の担当班を開催回次体制へ追加
     */
    public function store(StoreEditionSectionRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        unset($validated['festival_edition_id']);

        $editionSection = $this->editionSectionService->createEditionSection($edition, $validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "担当班「{$editionSection->name}」を体制に追加しました。",
                'edition_section' => $editionSection->presenter()->toModalPayload(),
            ]);
        }

        return redirect()->route('edition-sections.index', ['festival_edition_id' => $edition->id])
            ->with('success', "担当班「{$editionSection->name}」を体制に追加しました。");
    }

    /**
     * 担当班マスターから複数の担当班を開催回次体制へ一括追加
     */
    public function bulkStore(BulkStoreEditionSectionsRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);

        $created = $this->editionSectionService->bulkCreateFromMasters($edition, $validated['section_ids']);
        $count = $created->count();
        $message = $count > 0
            ? "担当班マスターから {$count} 件の担当班を体制に追加しました。"
            : '選択された担当班はすでにこの開催回次に編成されています。';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'added_count' => $count,
            ]);
        }

        return redirect()->route('edition-sections.index', ['festival_edition_id' => $edition->id])
            ->with('success', $message);
    }

    /**
     * 過去の開催回次から担当班体制をコピー
     */
    public function copyFrom(CopyEditionSectionsRequest $request, CopyEditionSectionsAction $copyAction): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $source = FestivalEdition::findOrFail((int) $validated['source_edition_id']);
        $target = FestivalEdition::findOrFail((int) $validated['target_edition_id']);
        $copyStaff = (bool) ($validated['copy_staff'] ?? true);

        try {
            $result = $copyAction->execute($source, $target, $copyStaff);
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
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

        return redirect()->route('edition-sections.index', ['festival_edition_id' => $target->id])
            ->with('success', $message);
    }

    /**
     * 開催回次別担当班体制の更新（班長・固定スタッフ・メモ）
     */
    public function update(UpdateEditionSectionRequest $request, EditionSection $editionSection): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $hasMembersInput = array_key_exists('member_staff_ids', $validated) || $request->boolean('sync_members');

        $updated = $this->editionSectionService->updateEditionSection($editionSection, $validated, $hasMembersInput);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "担当班「{$updated->name}」の体制を更新しました。",
                'edition_section' => $updated->presenter()->toModalPayload(),
            ]);
        }

        return redirect()->route('edition-sections.index', ['festival_edition_id' => $updated->festival_edition_id])
            ->with('success', "担当班「{$updated->name}」の体制を更新しました。");
    }

    /**
     * 開催回次別担当班体制の解除・削除
     */
    public function destroy(Request $request, EditionSection $editionSection): JsonResponse|RedirectResponse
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

        return redirect()->route('edition-sections.index', ['festival_edition_id' => $editionId])
            ->with('success', $result['message']);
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
}
