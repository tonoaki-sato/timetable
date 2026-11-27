<?php

namespace App\Http\Controllers;

use App\DTOs\GozaApplicationFilterDTO;
use App\Http\Requests\ReviewGozaApplicationRequest;
use App\Http\Requests\StoreGozaApplicationRequest;
use App\Http\Requests\UpdateGozaApplicationRequest;
use App\Models\GozaApplication;
use App\Services\GozaApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GozaApplicationController extends Controller
{
    public function __construct(
        protected GozaApplicationService $applicationService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', GozaApplication::class);

        $filter = GozaApplicationFilterDTO::fromArray($request->query());
        $canViewSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return view(
            'goza.applications.index',
            $this->applicationService->getIndexViewData($filter, $canViewSensitive)
        );
    }

    public function store(StoreGozaApplicationRequest $request): RedirectResponse
    {
        $this->authorize('create', GozaApplication::class);

        $canAdjustFee = $request->user()?->can('adjustFee', GozaApplication::class) ?? false;
        $application = $this->applicationService->createManualApplication($request->validated(), $canAdjustFee);

        return redirect()->route('goza.applications.index', ['festival_edition_id' => $application->festival_edition_id])
            ->with('success', "申込「{$application->application_code}」を手動登録しました。");
    }

    public function update(UpdateGozaApplicationRequest $request, GozaApplication $application): RedirectResponse
    {
        $this->authorize('update', $application);

        $canAdjustFee = $request->user()?->can('adjustFee', GozaApplication::class) ?? false;
        $updated = $this->applicationService->updateApplication($application, $request->validated(), $canAdjustFee);

        return redirect()->route('goza.applications.index', ['festival_edition_id' => $updated->festival_edition_id])
            ->with('success', "申込「{$updated->application_code}」を更新しました。");
    }

    public function review(ReviewGozaApplicationRequest $request, GozaApplication $application): RedirectResponse
    {
        $this->authorize('review', $application);

        $updated = $this->applicationService->updateReview($application, $request->validated());

        return redirect()->route('goza.applications.index', ['festival_edition_id' => $updated->festival_edition_id])
            ->with('success', "申込「{$updated->application_code}」の審査・通知状況を更新しました。");
    }

    public function destroy(GozaApplication $application): RedirectResponse
    {
        $this->authorize('delete', $application);

        $code = $application->application_code;
        $editionId = $application->festival_edition_id;
        $this->applicationService->deleteApplication($application);

        return redirect()->route('goza.applications.index', ['festival_edition_id' => $editionId])
            ->with('success', "申込「{$code}」を削除しました。");
    }
}
