<?php

namespace App\Http\Controllers;

use App\Actions\BoothFacility\CopyBoothFacilityMastersAction;
use App\DTOs\BoothFacilityFilterDTO;
use App\DTOs\CopyBoothFacilityMastersOptionsDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Http\Requests\CopyBoothFacilityMastersRequest;
use App\Http\Requests\StoreBoothFacilityMasterRequest;
use App\Http\Requests\UpdateBoothFacilityMasterRequest;
use App\Models\BoothFacilityMaster;
use App\Models\Timetable;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Services\BoothFacilityMasterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoothFacilityMasterController extends Controller
{
    public function __construct(
        protected BoothFacilityMasterService $masterService,
        protected TimetableRepositoryInterface $timetableRepository,
        protected CopyBoothFacilityMastersAction $copyAction,
    ) {}

    /**
     * ブース・設備マスター一覧およびサマリー表示
     */
    public function index(Request $request, Timetable $timetable): View
    {
        $this->authorize('viewAny', BoothFacilityMaster::class);

        $filter = BoothFacilityFilterDTO::fromArray($request->only([
            'group',
            'area_id',
            'category',
            'placement_status',
            'search',
            'sort',
            'direction',
            'per_page',
        ]));

        $areas = $this->masterService->getSelectableAreas($timetable);
        $activeBaseMap = $this->masterService->getActiveBaseMap($timetable);
        $summary = $this->masterService->buildSummary($timetable, $areas, $activeBaseMap);
        $masters = $this->masterService->paginate($timetable, $filter, $activeBaseMap);

        $equipments = $this->masterService->getEquipmentsForSelect();
        $vendors = $this->masterService->getVendorsForSelect();
        $gozaApplications = $this->masterService->getGozaApplicationsForSelect($timetable);
        $nextCodeSuggestions = $this->masterService->getNextCodeSuggestions($timetable, $areas);
        $unassignedApprovedCount = $this->masterService->getUnassignedApprovedApplicationsCount($timetable);

        $otherTimetables = $this->timetableRepository->getAll()
            ->reject(static fn (Timetable $t): bool => (int) $t->id === (int) $timetable->id)
            ->values();

        return view('booth_facility_masters.index', [
            'timetable' => $timetable,
            'filter' => $filter,
            'summary' => $summary,
            'masters' => $masters,
            'areas' => $areas,
            'activeBaseMap' => $activeBaseMap,
            'categories' => BoothFacilityCategory::cases(),
            'boothCategories' => BoothFacilityCategory::boothCases(),
            'facilityCategories' => BoothFacilityCategory::facilityCases(),
            'boothTypes' => BoothType::cases(),
            'equipments' => $equipments,
            'vendors' => $vendors,
            'gozaApplications' => $gozaApplications,
            'otherTimetables' => $otherTimetables,
            'nextCodeSuggestions' => $nextCodeSuggestions,
            'unassignedApprovedCount' => $unassignedApprovedCount,
        ]);
    }

    /**
     * ブース・設備マスターの新規登録
     */
    public function store(StoreBoothFacilityMasterRequest $request, Timetable $timetable): RedirectResponse
    {
        $this->authorize('create', BoothFacilityMaster::class);

        $master = $this->masterService->create($timetable, $request->validated());

        return redirect()
            ->route('timetables.booth-facility-masters.index', $timetable)
            ->with('status', "ブース・設備「{$master->code}」を登録しました。");
    }

    /**
     * ブース・設備マスターの更新
     */
    public function update(
        UpdateBoothFacilityMasterRequest $request,
        Timetable $timetable,
        BoothFacilityMaster $boothFacilityMaster
    ): RedirectResponse {
        if ((int) $boothFacilityMaster->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        $this->authorize('update', $boothFacilityMaster);

        $updated = $this->masterService->update($boothFacilityMaster, $request->validated());

        return redirect()
            ->route('timetables.booth-facility-masters.index', $timetable)
            ->with('status', "ブース・設備「{$updated->code}」を更新しました。");
    }

    /**
     * ブース・設備マスターの削除
     */
    public function destroy(Timetable $timetable, BoothFacilityMaster $boothFacilityMaster): RedirectResponse
    {
        if ((int) $boothFacilityMaster->timetable_id !== (int) $timetable->id) {
            abort(404);
        }

        $this->authorize('delete', $boothFacilityMaster);

        $code = $boothFacilityMaster->code;
        $this->masterService->delete($boothFacilityMaster);

        return redirect()
            ->route('timetables.booth-facility-masters.index', $timetable)
            ->with('status', "ブース・設備「{$code}」を削除しました。");
    }

    /**
     * 他運行日からブース・設備マスターをコピー
     */
    public function copyFrom(CopyBoothFacilityMastersRequest $request, Timetable $timetable): RedirectResponse
    {
        $this->authorize('create', BoothFacilityMaster::class);

        $validated = $request->validated();
        $sourceTimetable = $this->timetableRepository->findOrFail((int) $validated['source_timetable_id']);

        $result = $this->copyAction->execute(new CopyBoothFacilityMastersOptionsDTO(
            sourceTimetable: $sourceTimetable,
            targetTimetable: $timetable,
            overwrite: (bool) $validated['overwrite'],
            copyMapPlacements: (bool) $validated['copy_map_placements'],
            syncBaseMapOnPlacementCopy: true,
        ));

        return redirect()
            ->route('timetables.booth-facility-masters.index', $timetable)
            ->with(
                'status',
                "「{$sourceTimetable->name}」からブース・設備マスター {$result['masters_count']}件"
                .($result['placements_count'] > 0 ? "・会場図面配置 {$result['placements_count']}件" : '')
                .'をコピーしました。'
            );
    }
}
