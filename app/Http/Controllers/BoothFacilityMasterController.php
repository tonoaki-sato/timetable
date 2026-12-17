<?php

namespace App\Http\Controllers;

use App\Actions\BoothFacility\CopyBoothFacilityMastersAction;
use App\DTOs\BoothFacilityFilterDTO;
use App\DTOs\BoothFacilitySummaryDTO;
use App\DTOs\CopyBoothFacilityMastersOptionsDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\ParticipationDay;
use App\Http\Requests\CopyBoothFacilityMastersRequest;
use App\Http\Requests\StoreBoothFacilityMasterRequest;
use App\Http\Requests\UpdateBoothFacilityMasterRequest;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\BoothFacilityMasterService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoothFacilityMasterController extends Controller
{
    public function __construct(
        protected BoothFacilityMasterService $masterService,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected CopyBoothFacilityMastersAction $copyAction,
    ) {}

    /**
     * ブース・設備マスター一覧およびサマリー表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', BoothFacilityMaster::class);

        $requestedEditionId = $request->filled('festival_edition_id')
            ? $request->integer('festival_edition_id')
            : null;
        $edition = $this->masterService->resolveEdition($requestedEditionId, $request);
        $editions = $this->masterService->getAllEditions();

        $filter = BoothFacilityFilterDTO::fromArray($request->only([
            'group',
            'area_id',
            'category',
            'participation_days',
            'placement_status',
            'search',
            'sort',
            'direction',
            'per_page',
        ]));

        if (! $edition instanceof FestivalEdition) {
            return view('booth_facility_masters.index', [
                'edition' => null,
                'editions' => $editions,
                'otherEditions' => new Collection,
                'filter' => $filter,
                'summary' => new BoothFacilitySummaryDTO(0, 0, 0, 0, 0, [], [], [], [], []),
                'masters' => null,
                'areas' => new Collection,
                'activeBoothSiteMap' => null,
                'categories' => BoothFacilityCategory::cases(),
                'boothCategories' => BoothFacilityCategory::boothCases(),
                'facilityCategories' => BoothFacilityCategory::facilityCases(),
                'participationDays' => ParticipationDay::cases(),
                'boothTypes' => BoothType::cases(),
                'equipments' => new Collection,
                'vendors' => new Collection,
                'gozaApplications' => new Collection,
                'nextCodeSuggestions' => ['by_area' => [], 'by_category' => [], 'default_booth' => 'A01'],
                'unassignedApprovedCount' => 0,
            ]);
        }

        $areas = $this->masterService->getSelectableAreas($edition);
        $activeBoothSiteMap = $this->masterService->getActiveBoothSiteMap($edition);
        $summary = $this->masterService->buildSummary($edition, $areas, $activeBoothSiteMap);
        $masters = $this->masterService->paginate($edition, $filter, $activeBoothSiteMap);

        $equipments = $this->masterService->getEquipmentsForSelect();
        $vendors = $this->masterService->getVendorsForSelect();
        $gozaApplications = $this->masterService->getGozaApplicationsForSelect($edition);
        $nextCodeSuggestions = $this->masterService->getNextCodeSuggestions($edition, $areas);
        $unassignedApprovedCount = $this->masterService->getUnassignedApprovedApplicationsCount($edition);

        $otherEditions = $editions
            ->reject(static fn (FestivalEdition $e): bool => (int) $e->id === (int) $edition->id)
            ->values();

        return view('booth_facility_masters.index', [
            'edition' => $edition,
            'editions' => $editions,
            'otherEditions' => $otherEditions,
            'filter' => $filter,
            'summary' => $summary,
            'masters' => $masters,
            'areas' => $areas,
            'activeBoothSiteMap' => $activeBoothSiteMap,
            'categories' => BoothFacilityCategory::cases(),
            'boothCategories' => BoothFacilityCategory::boothCases(),
            'facilityCategories' => BoothFacilityCategory::facilityCases(),
            'participationDays' => ParticipationDay::cases(),
            'boothTypes' => BoothType::cases(),
            'equipments' => $equipments,
            'vendors' => $vendors,
            'gozaApplications' => $gozaApplications,
            'nextCodeSuggestions' => $nextCodeSuggestions,
            'unassignedApprovedCount' => $unassignedApprovedCount,
        ]);
    }

    /**
     * ブース・設備マスターの新規登録
     */
    public function store(StoreBoothFacilityMasterRequest $request): RedirectResponse
    {
        $this->authorize('create', BoothFacilityMaster::class);

        $validated = $request->validated();
        $edition = $this->editionRepository->findById((int) $validated['festival_edition_id']);
        abort_if(! $edition instanceof FestivalEdition, 404);

        $master = $this->masterService->create($edition, $validated);

        return redirect()
            ->route('booth-facility-masters.index', ['festival_edition_id' => $edition->id])
            ->with('status', "ブース・設備「{$master->code}」を登録しました。");
    }

    /**
     * ブース・設備マスターの更新
     */
    public function update(
        UpdateBoothFacilityMasterRequest $request,
        BoothFacilityMaster $boothFacilityMaster
    ): RedirectResponse {
        $this->authorize('update', $boothFacilityMaster);

        $updated = $this->masterService->update($boothFacilityMaster, $request->validated());

        return redirect()
            ->route('booth-facility-masters.index', ['festival_edition_id' => $updated->festival_edition_id])
            ->with('status', "ブース・設備「{$updated->code}」を更新しました。");
    }

    /**
     * ブース・設備マスターの削除
     */
    public function destroy(BoothFacilityMaster $boothFacilityMaster): RedirectResponse
    {
        $this->authorize('delete', $boothFacilityMaster);

        $editionId = $boothFacilityMaster->festival_edition_id;
        $code = $boothFacilityMaster->code;
        $this->masterService->delete($boothFacilityMaster);

        return redirect()
            ->route('booth-facility-masters.index', ['festival_edition_id' => $editionId])
            ->with('status', "ブース・設備「{$code}」を削除しました。");
    }

    /**
     * 別開催回次からブース・設備マスターをコピー
     */
    public function copyFrom(CopyBoothFacilityMastersRequest $request): RedirectResponse
    {
        $this->authorize('create', BoothFacilityMaster::class);

        $validated = $request->validated();
        $sourceEdition = $this->editionRepository->findById((int) $validated['source_festival_edition_id']);
        $targetEdition = $this->editionRepository->findById((int) $validated['target_festival_edition_id']);
        abort_if(! $sourceEdition instanceof FestivalEdition || ! $targetEdition instanceof FestivalEdition, 404);

        $result = $this->copyAction->execute(new CopyBoothFacilityMastersOptionsDTO(
            sourceEdition: $sourceEdition,
            targetEdition: $targetEdition,
            overwrite: (bool) $validated['overwrite'],
            copyMapPlacements: (bool) $validated['copy_map_placements'],
        ));

        return redirect()
            ->route('booth-facility-masters.index', ['festival_edition_id' => $targetEdition->id])
            ->with(
                'status',
                "「{$sourceEdition->name}」からブース・設備マスター {$result['masters_count']}件"
                .($result['placements_count'] > 0 ? "・会場図面配置 {$result['placements_count']}件" : '')
                .'をコピーしました。'
            );
    }
}
