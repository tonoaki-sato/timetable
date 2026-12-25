<?php

namespace App\Http\Controllers\Assignments;

use App\Enums\SectionStaffRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\AttachSectionStaffRequest;
use App\Http\Requests\UpdateSectionStaffRequest;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\SectionDispatchService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SectionStaffAssignmentController extends Controller
{
    public function __construct(
        protected SectionDispatchService $dispatchService,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected EditionSectionRepositoryInterface $editionSectionRepository,
    ) {}

    public function store(AttachSectionStaffRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = $this->editionRepository->findById((int) $validated['festival_edition_id']) ?? abort(404);
        $editionSection = $this->editionSectionRepository->findForEditionById($edition, (int) $validated['edition_section_id']) ?? abort(404);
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
            if ($request->wantsJson()) {
                throw $e;
            }

            return back()->with('error', $e->getMessage())->withInput();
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

    public function update(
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
            if ($request->wantsJson()) {
                throw $e;
            }

            return back()->with('error', $e->getMessage())->withInput();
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

    public function destroy(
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
            if ($request->wantsJson()) {
                throw $e;
            }

            return back()->with('error', $e->getMessage())->withInput();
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
}
