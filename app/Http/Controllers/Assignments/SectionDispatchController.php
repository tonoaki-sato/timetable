<?php

namespace App\Http\Controllers\Assignments;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSectionDispatchRequest;
use App\Models\EditionSection;
use App\Models\SectionDispatch;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\SectionDispatchService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SectionDispatchController extends Controller
{
    public function __construct(
        protected SectionDispatchService $dispatchService,
        protected FestivalEditionRepositoryInterface $editionRepository,
    ) {}

    public function store(StoreSectionDispatchRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = $this->editionRepository->findById((int) $validated['festival_edition_id']) ?? abort(404);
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
            if ($request->wantsJson()) {
                throw $e;
            }

            return back()->with('error', $e->getMessage())->withInput();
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

    public function returnDispatch(Request $request, SectionDispatch $dispatch): RedirectResponse|JsonResponse
    {
        $this->authorize('update', EditionSection::class);

        try {
            $returned = $this->dispatchService->returnToSourceSection($dispatch);
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                throw $e;
            }

            return back()->with('error', $e->getMessage())->withInput();
        }

        $staffName = $returned->staff?->name ?? 'スタッフ';
        $sourceName = $returned->sourceSection?->name ?? '派遣元班';
        $message = "{$staffName} さんを{$sourceName}へ帰任させました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'dispatch' => [
                    'id' => (int) $returned->id,
                    'status' => $returned->status,
                    'returned_at' => $returned->returned_at?->toIso8601String(),
                    'staff_name' => $staffName,
                    'source_section_name' => $sourceName,
                ],
            ]);
        }

        return redirect()->route('assignments.index', array_filter([
            'festival_edition_id' => $returned->festival_edition_id,
            'date' => $returned->target_date?->toDateString(),
            'tab' => 'dispatch',
        ]))->with('success', $message);
    }
}
