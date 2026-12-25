<?php

namespace App\Http\Controllers\Assignments;

use App\Actions\Staff\RegisterWalkInStaffAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWalkInStaffRequest;
use App\Http\Requests\UpsertStaffDayCheckinRequest;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\QRCodeService;
use App\Services\StaffDayCheckinService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class StaffDayCheckinController extends Controller
{
    public function __construct(
        protected StaffDayCheckinService $checkinService,
        protected QRCodeService $qrCodeService,
        protected FestivalEditionRepositoryInterface $editionRepository,
    ) {}

    public function upsert(UpsertStaffDayCheckinRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = $this->editionRepository->findById((int) $validated['festival_edition_id']) ?? abort(404);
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

    public function storeWalkIn(
        StoreWalkInStaffRequest $request,
        RegisterWalkInStaffAction $walkInAction
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $edition = $this->editionRepository->findById((int) $validated['festival_edition_id']) ?? abort(404);

        try {
            $result = $walkInAction->execute($edition, $validated, $request->user()?->id);
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                throw $e;
            }

            return back()->with('error', $e->getMessage())->withInput();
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
}
