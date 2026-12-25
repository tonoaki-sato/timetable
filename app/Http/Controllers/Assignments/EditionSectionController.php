<?php

namespace App\Http\Controllers\Assignments;

use App\Actions\Section\CopyEditionSectionsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkStoreEditionSectionsRequest;
use App\Http\Requests\CopyEditionSectionsRequest;
use App\Http\Requests\StoreEditionSectionRequest;
use App\Http\Requests\UpdateEditionSectionRequest;
use App\Models\EditionSection;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\EditionSectionService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EditionSectionController extends Controller
{
    public function __construct(
        protected EditionSectionService $editionSectionService,
        protected FestivalEditionRepositoryInterface $editionRepository,
    ) {}

    public function store(StoreEditionSectionRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = $this->editionRepository->findById((int) $validated['festival_edition_id']) ?? abort(404);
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

    public function bulkStore(BulkStoreEditionSectionsRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = $this->editionRepository->findById((int) $validated['festival_edition_id']) ?? abort(404);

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

    public function copyFrom(
        CopyEditionSectionsRequest $request,
        CopyEditionSectionsAction $copyAction
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $source = $this->editionRepository->findById((int) $validated['source_edition_id']) ?? abort(404);
        $target = $this->editionRepository->findById((int) $validated['target_edition_id']) ?? abort(404);
        $copyStaff = (bool) ($validated['copy_staff'] ?? true);

        try {
            $result = $copyAction->execute($source, $target, $copyStaff);
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                throw $e;
            }

            return back()->with('error', $e->getMessage())->withInput();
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

    public function update(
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

    public function destroy(Request $request, EditionSection $editionSection): RedirectResponse|JsonResponse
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
}
