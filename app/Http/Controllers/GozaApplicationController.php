<?php

namespace App\Http\Controllers;

use App\Actions\Goza\DownloadGozaApplicationsPdfAction;
use App\DTOs\Goza\GozaApplicationFilterDTO;
use App\Http\Requests\Goza\BulkReviewGozaApplicationsRequest;
use App\Http\Requests\Goza\ReviewGozaApplicationRequest;
use App\Http\Requests\Goza\StoreGozaApplicationRequest;
use App\Http\Requests\Goza\UpdateGozaApplicationRequest;
use App\Models\GozaApplication;
use App\Services\GozaApplicationService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class GozaApplicationController extends Controller
{
    /**
     * @var array<int, string>
     */
    protected const array INDEX_QUERY_KEYS = [
        'festival_edition_id',
        'source',
        'member_type',
        'booth_category',
        'status',
        'notification_status',
        'confirmed',
        'watchlisted',
        'search',
        'sort',
        'direction',
        'per_page',
        'page',
    ];

    public function __construct(
        protected GozaApplicationService $applicationService,
        protected WorkspaceContextService $workspaceContextService,
        protected DownloadGozaApplicationsPdfAction $applicationsPdfAction,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', GozaApplication::class);

        $filter = $this->resolveFilterFromRequest($request);
        $canViewSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return view(
            'goza.applications.index',
            $this->applicationService->getIndexViewData($filter, $canViewSensitive)
        );
    }

    public function exportPdf(Request $request): Response
    {
        $this->authorize('viewAny', GozaApplication::class);

        $filter = $this->resolveFilterFromRequest($request);
        $canViewSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return $this->applicationsPdfAction->execute($filter, $canViewSensitive);
    }

    protected function resolveFilterFromRequest(Request $request): GozaApplicationFilterDTO
    {
        $query = $request->query();
        if (! $request->filled('festival_edition_id')) {
            $selectedEditionId = $this->workspaceContextService->getSelectedEdition($request)?->id;
            if ($selectedEditionId !== null) {
                $query['festival_edition_id'] = $selectedEditionId;
            }
        }

        return GozaApplicationFilterDTO::fromArray($query);
    }

    public function store(StoreGozaApplicationRequest $request): RedirectResponse
    {
        $this->authorize('create', GozaApplication::class);

        $canAdjustFee = $request->user()?->can('adjustFee', GozaApplication::class) ?? false;
        $application = $this->applicationService->createManualApplication($request->validated(), $canAdjustFee);

        return $this->redirectToIndex($request, $application->festival_edition_id)
            ->with('success', "申込「{$application->application_code}」を手動登録しました。");
    }

    public function update(UpdateGozaApplicationRequest $request, GozaApplication $application): RedirectResponse
    {
        $this->authorize('update', $application);

        $canAdjustFee = $request->user()?->can('adjustFee', GozaApplication::class) ?? false;
        $updated = $this->applicationService->updateApplication($application, $request->validated(), $canAdjustFee);

        return $this->redirectToIndex($request, $updated->festival_edition_id)
            ->with('success', "申込「{$updated->application_code}」を更新しました。");
    }

    public function review(ReviewGozaApplicationRequest $request, GozaApplication $application): RedirectResponse
    {
        $this->authorize('review', $application);

        $updated = $this->applicationService->updateReview($application, $request->validated());

        return $this->redirectToIndex($request, $updated->festival_edition_id)
            ->with('success', "申込「{$updated->application_code}」の審査・通知状況を更新しました。");
    }

    public function bulkReview(BulkReviewGozaApplicationsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $count = $this->applicationService->bulkUpdateReview($validated['application_ids'], $validated);

        return $this->redirectToIndex($request)
            ->with('success', "{$count}件の申込の審査・通知状況を一括更新しました。");
    }

    public function destroy(Request $request, GozaApplication $application): RedirectResponse
    {
        $this->authorize('delete', $application);

        $code = $application->application_code;
        $editionId = $application->festival_edition_id;
        $this->applicationService->deleteApplication($application);

        return $this->redirectToIndex($request, $editionId)
            ->with('success', "申込「{$code}」を削除しました。");
    }

    protected function redirectToIndex(Request $request, ?int $fallbackEditionId = null): RedirectResponse
    {
        $rawQuery = $request->input('return_query', []);
        $query = [];

        if (is_array($rawQuery)) {
            foreach (self::INDEX_QUERY_KEYS as $key) {
                $val = $rawQuery[$key] ?? null;
                if ($val !== null && $val !== '') {
                    $query[$key] = (string) $val;
                }
            }
        }

        if (! isset($query['festival_edition_id']) && $fallbackEditionId !== null) {
            $query['festival_edition_id'] = (string) $fallbackEditionId;
        }

        return redirect()->route('goza.applications.index', $query);
    }
}
